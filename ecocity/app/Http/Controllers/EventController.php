<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Event\ChangeEventStatusRequest;
use App\Http\Requests\Event\StoreEventAttendanceRequest;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventStatusHistory;
use App\Services\AuditService;
use App\Services\EventStatusService;
use App\Services\ImageProcessorService;
use App\Services\WaitlistService;
use App\Support\DateTimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user?->is_admin ?? false;

        $directionSlug = (string) $request->query('direction', '');
        $statusFilter = (string) $request->query('status', '');
        $period = (string) $request->query('period', 'upcoming');
        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'date_asc');

        $query = Event::with('direction')
            ->withSum('confirmedRegistrations as occupied_seats', 'people_count');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft->value);
        }

        if ($directionSlug !== '') {
            $query->whereHas('direction', fn ($q) => $q->where('slug', $directionSlug));
        }

        if ($statusFilter !== '' && EventStatus::tryFrom($statusFilter)) {
            if ($statusFilter !== EventStatus::Draft->value || $isAdmin) {
                $query->where('status', $statusFilter);
            }
        }

        $now = now('UTC');
        if ($period === 'upcoming') {
            $query->where('ends_at', '>=', $now);
        } elseif ($period === 'past') {
            $query->where('ends_at', '<', $now);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($sort === 'date_desc') {
            $query->orderByDesc('starts_at');
        } elseif ($sort === 'seats_desc') {
            $query->orderByRaw('(max_participants - COALESCE(occupied_seats, 0)) DESC');
        } else {
            $query->orderBy('starts_at');
        }

        $events = $query->paginate(9)->withQueryString();
        $directions = Direction::orderBy('id')->get();
        $statuses = EventStatus::cases();

        return view('events.index', compact(
            'events',
            'directions',
            'statuses',
            'directionSlug',
            'statusFilter',
            'period',
            'search',
            'sort',
            'isAdmin'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);
        $directions = Direction::orderBy('id')->get();

        return view('events.create', compact('directions'));
    }

    public function store(
        StoreEventRequest $request,
        ImageProcessorService $imageProcessor,
        AuditService $audit
    ): RedirectResponse {
        Gate::authorize('create', Event::class);

        $paths = ['preview' => null, 'full' => null];
        if ($request->hasFile('image')) {
            $paths = $imageProcessor->processEventImage($request->file('image'));
        }

        $event = DB::transaction(function () use ($request, $paths): Event {
            $e = new Event([
                'direction_id' => (int) $request->validated('direction_id'),
                'title' => trim($request->validated('title')),
                'description' => trim($request->validated('description')),
                'starts_at' => DateTimeHelper::fromAlmatyInput($request->validated('starts_at')),
                'ends_at' => DateTimeHelper::fromAlmatyInput($request->validated('ends_at')),
                'registration_starts_at' => DateTimeHelper::fromAlmatyInput($request->validated('registration_starts_at')),
                'registration_ends_at' => DateTimeHelper::fromAlmatyInput($request->validated('registration_ends_at')),
                'location' => trim($request->validated('location')),
                'max_participants' => (int) $request->validated('max_participants'),
                'image_preview_path' => $paths['preview'],
                'image_full_path' => $paths['full'],
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
            $e->status = EventStatus::Draft;
            $e->save();

            EventStatusHistory::create([
                'event_id' => $e->id,
                'actor_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => EventStatus::Draft->value,
                'comment' => 'Создание мероприятия',
            ]);

            return $e;
        });

        $audit->log($request->user(), 'event.created', $event, null, ['title' => $event->title]);

        return redirect()->route('events.show', $event)->with('success', 'Мероприятие создано в статусе «Черновик».');
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        $isAdmin = $user?->is_admin ?? false;

        if ($event->status === EventStatus::Draft && ! $isAdmin) {
            abort(404);
        }

        $event->load([
            'direction',
            'statusHistories.actor',
            'confirmedRegistrations.team',
            'confirmedRegistrations.members.attendance',
            'waitlistRegistrations.team',
        ]);

        $userTeam = $user?->currentTeam();
        $isCaptain = $user && $userTeam && $user->isCaptainOf($userTeam);
        $teamRegistration = null;
        if ($userTeam) {
            $teamRegistration = $event->registrations()
                ->where('team_id', $userTeam->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->first();
        }

        return view('events.show', compact(
            'event',
            'isAdmin',
            'userTeam',
            'isCaptain',
            'teamRegistration'
        ));
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);
        $directions = Direction::orderBy('id')->get();

        return view('events.edit', compact('event', 'directions'));
    }

    public function update(
        UpdateEventRequest $request,
        Event $event,
        ImageProcessorService $imageProcessor,
        WaitlistService $waitlistService,
        AuditService $audit
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $submittedVersion = (int) $request->validated('version');
        if ($submittedVersion !== (int) $event->version) {
            return back()
                ->withInput()
                ->withErrors(['version' => __('ecocity.optimistic_lock')]);
        }

        $newMax = (int) $request->validated('max_participants');
        $occupied = $event->occupiedSeats();
        if ($newMax < $occupied) {
            return back()
                ->withInput()
                ->withErrors(['max_participants' => "Максимальное количество участников не может быть меньше уже занятых мест ({$occupied})."]);
        }

        $newPaths = null;
        if ($request->hasFile('image')) {
            $newPaths = $imageProcessor->processEventImage($request->file('image'));
        }

        $oldImagePreview = $event->image_preview_path;
        $oldImageFull = $event->image_full_path;
        $oldMax = $event->max_participants;

        DB::transaction(function () use ($request, $event, $submittedVersion, $newPaths, $newMax, $oldMax, $waitlistService): void {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->version !== $submittedVersion) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'version' => __('ecocity.optimistic_lock'),
                ]);
            }

            $locked->direction_id = (int) $request->validated('direction_id');
            $locked->title = trim($request->validated('title'));
            $locked->description = trim($request->validated('description'));
            $locked->starts_at = DateTimeHelper::fromAlmatyInput($request->validated('starts_at'));
            $locked->ends_at = DateTimeHelper::fromAlmatyInput($request->validated('ends_at'));
            $locked->registration_starts_at = DateTimeHelper::fromAlmatyInput($request->validated('registration_starts_at'));
            $locked->registration_ends_at = DateTimeHelper::fromAlmatyInput($request->validated('registration_ends_at'));
            $locked->location = trim($request->validated('location'));
            $locked->max_participants = $newMax;
            $locked->updated_by = $request->user()->id;
            $locked->version = $locked->version + 1;

            if ($newPaths) {
                $locked->image_preview_path = $newPaths['preview'];
                $locked->image_full_path = $newPaths['full'];
            }

            $locked->save();

            if ($newMax > $oldMax && $locked->status === EventStatus::RegistrationOpen) {
                $waitlistService->promote($locked);
            }
        }, 3);

        if ($newPaths) {
            $imageProcessor->deletePaths($oldImagePreview, $oldImageFull);
        }

        $audit->log($request->user(), 'event.updated', $event, ['max_participants' => $oldMax], ['max_participants' => $newMax]);

        return redirect()->route('events.show', $event)->with('success', 'Изменения мероприятия сохранены.');
    }

    public function destroy(
        Request $request,
        Event $event,
        ImageProcessorService $imageProcessor,
        AuditService $audit
    ): RedirectResponse {
        Gate::authorize('delete', $event);

        $title = $event->title;
        $preview = $event->image_preview_path;
        $full = $event->image_full_path;

        $event->delete();
        $imageProcessor->deletePaths($preview, $full);

        $audit->log($request->user(), 'event.deleted', null, ['title' => $title]);

        return redirect()->route('events.index')->with('success', "Черновик мероприятия «{$title}» удалён.");
    }

    public function changeStatus(
        ChangeEventStatusRequest $request,
        Event $event,
        EventStatusService $statusService
    ): RedirectResponse {
        Gate::authorize('changeStatus', $event);

        $target = EventStatus::from($request->validated('status'));
        $statusService->changeStatus($event, $target, $request->user(), $request->validated('cancel_reason'));

        return redirect()->route('events.show', $event)
            ->with('success', "Статус мероприятия изменён на «{$target->label()}».");
    }

    public function storeAttendance(
        StoreEventAttendanceRequest $request,
        Event $event,
        AuditService $audit
    ): RedirectResponse {
        if (! $event->canEditAttendance()) {
            return back()->withErrors(['attendance' => 'Отметка присутствия доступна только для завершённых мероприятий в течение 7 дней после окончания.']);
        }

        $attendedIds = collect($request->validated('attended', []))->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($event, $attendedIds, $request): void {
            $members = $event->confirmedRegistrations()
                ->with('members')
                ->get()
                ->flatMap(fn ($reg) => $reg->members);

            foreach ($members as $member) {
                EventAttendance::updateOrCreate(
                    ['event_registration_member_id' => $member->id],
                    [
                        'attended' => in_array($member->id, $attendedIds, true),
                        'marked_by' => $request->user()->id,
                        'marked_at' => now('UTC'),
                    ]
                );
            }
        });

        $audit->log($request->user(), 'event.attendance_saved', $event, null, ['attended_count' => count($attendedIds)]);

        return redirect()->route('events.show', $event)->with('success', 'Отметки присутствия участников сохранены.');
    }
}
