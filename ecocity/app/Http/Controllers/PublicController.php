<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\VolunteerApplication;
use App\Models\VolunteerApplicationAvailability;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\StatisticsService;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(StatisticsService $statistics): View
    {
        $upcomingEvents = Event::with('direction')
            ->withSum('confirmedRegistrations as occupied_seats', 'people_count')
            ->where('status', EventStatus::RegistrationOpen)
            ->where('starts_at', '>', now('UTC'))
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $directions = Direction::orderBy('id')->get();
        $stats = $statistics->getPublicStats();

        return view('public.home', compact('upcomingEvents', 'directions', 'stats'));
    }

    public function about(StatisticsService $statistics): View
    {
        $directions = Direction::withCount([
            'events as completed_events_count' => fn ($q) => $q->where('status', EventStatus::Completed),
        ])->orderBy('id')->get();

        $stats = $statistics->getPublicStats();

        return view('public.about', compact('directions', 'stats'));
    }

    public function volunteerForm(Request $request): View
    {
        $directions = Direction::orderBy('id')->get();
        $selectedDirection = $request->query('direction');

        return view('public.volunteer', compact('directions', 'selectedDirection'));
    }

    public function submitVolunteer(
        StoreVolunteerApplicationRequest $request,
        NotificationService $notifications,
        AuditService $audit
    ): RedirectResponse {
        $key = 'volunteer-form:' . $request->ip();
        $maxAttempts = (int) config('ecocity.volunteer_form_rate_limit', 3);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withInput()
                ->withErrors(['email' => "Превышен лимит отправки заявок. Повторите попытку через {$seconds} сек."]);
        }

        RateLimiter::hit($key, 600);

        $email = mb_strtolower(trim($request->validated('email')), 'UTF-8');
        $alreadyPending = VolunteerApplication::where('status', VolunteerApplicationStatus::Pending)
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->exists();

        if ($alreadyPending) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Заявка с таким адресом электронной почты уже находится на рассмотрении.']);
        }

        $application = DB::transaction(function () use ($request, $email): VolunteerApplication {
            $app = new VolunteerApplication([
                'full_name' => trim($request->validated('full_name')),
                'email' => $email,
                'phone' => PhoneHelper::normalize($request->validated('phone')),
                'participation_format' => $request->validated('participation_format'),
                'team_name' => $request->validated('participation_format') === 'team'
                    ? trim((string) $request->validated('team_name'))
                    : null,
                'direction_id' => (int) $request->validated('direction_id'),
                'comment' => $request->validated('comment') ? trim((string) $request->validated('comment')) : null,
            ]);
            $app->status = VolunteerApplicationStatus::Pending;
            $app->save();

            foreach ($request->validated('preferred_times') as $slot) {
                VolunteerApplicationAvailability::create([
                    'volunteer_application_id' => $app->id,
                    'time_slot' => $slot,
                ]);
            }

            return $app;
        });

        $notifications->notifyAdmins(
            'Новая заявка волонтёра',
            "Поступила заявка №{$application->id} от {$application->full_name} ({$application->email}).",
            route('applications.show', $application)
        );

        $audit->log(null, 'volunteer_application.submitted', $application, null, [
            'email' => $application->email,
            'format' => $application->participation_format,
        ], "Гость ({$application->email})");

        return redirect()->route('volunteer.thanks')->with('application_id', $application->id);
    }

    public function volunteerThanks(): View
    {
        return view('public.volunteer-thanks');
    }
}
