<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEcoEventRequest;
use App\Models\EcoEvent;
use App\Services\AuditService;
use App\Services\EventRegistrationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EcoEventController extends Controller
{
    public function show(EcoEvent $event): View
    {
        $event->load(['organizer', 'activeRegistrations.user', 'activeRegistrations.team']);
        $userRegistration = auth()->check()
            ? $event->registrations()->where('user_id', auth()->id())->first()
            : null;
        $userTeams = auth()->check() ? auth()->user()->teams : collect();

        return view('events.show', compact('event', 'userRegistration', 'userTeams'));
    }

    public function create(): View
    {
        Gate::authorize('create', EcoEvent::class);
        return view('events.create');
    }

    public function store(StoreEcoEventRequest $request, AuditService $audit): RedirectResponse
    {
        Gate::authorize('create', EcoEvent::class);

        $data = $request->validated();
        $event = EcoEvent::create([
            ...$data,
            'organizer_id' => $request->user()->id,
            'slug' => Str::slug($data['title']) . '-' . Str::lower(Str::random(5)),
            'status' => 'published',
        ]);

        $audit->log($request->user()->id, 'event.created', EcoEvent::class, $event->id);

        return redirect()->route('events.show', $event)->with('success', 'Эко-мероприятие успешно опубликовано!');
    }

    public function register(
        Request $request,
        EcoEvent $event,
        EventRegistrationService $registrationService
    ): RedirectResponse {
        $request->validate([
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
        ]);

        try {
            $registrationService->register($event, $request->user(), $request->integer('team_id') ?: null);
            return back()->with('success', 'Вы успешно записались на мероприятие!');
        } catch (DomainException $e) {
            return back()->withErrors(['registration' => $e->getMessage()]);
        }
    }

    public function cancelRegistration(
        Request $request,
        EcoEvent $event,
        EventRegistrationService $registrationService
    ): RedirectResponse {
        try {
            $registrationService->cancel($event, $request->user());
            return back()->with('success', 'Регистрация отменена.');
        } catch (DomainException $e) {
            return back()->withErrors(['registration' => $e->getMessage()]);
        }
    }

    public function complete(
        Request $request,
        EcoEvent $event,
        EventRegistrationService $registrationService
    ): RedirectResponse {
        Gate::authorize('complete', $event);

        $validated = $request->validate([
            'attended_user_ids' => ['required', 'array', 'min:1'],
            'attended_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        try {
            $count = $registrationService->completeAndAward($event, $validated['attended_user_ids']);
            return back()->with('success', "Мероприятие завершено! Эко-баллы начислены ({$count} уч.).");
        } catch (DomainException $e) {
            return back()->withErrors(['complete' => $e->getMessage()]);
        }
    }
}
