<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\CancelEventRegistrationRequest;
use App\Http\Requests\Event\ExcludeTeamFromEventRequest;
use App\Http\Requests\Event\RegisterTeamForEventRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;

class EventRegistrationController extends Controller
{
    public function store(
        RegisterTeamForEventRequest $request,
        Event $event,
        EventRegistrationService $service
    ): RedirectResponse {
        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team || ! $user->isCaptainOf($team)) {
            return back()->withErrors(['registration' => 'Регистрировать команду на мероприятие может только капитан активной команды.']);
        }

        $reg = $service->register($event, $team, $user, (bool) $request->boolean('join_waitlist'));

        $msg = $reg->status->value === 'confirmed'
            ? "Команда «{$team->name}» зарегистрирована на мероприятие!"
            : "Команда «{$team->name}» добавлена в лист ожидания (позиция #{$reg->queue_position}).";

        return redirect()->route('events.show', $event)->with('success', $msg);
    }

    public function destroy(
        CancelEventRegistrationRequest $request,
        Event $event,
        EventRegistrationService $service
    ): RedirectResponse {
        $user = $request->user();
        $team = $user->currentTeam();

        if (! $team || ! $user->isCaptainOf($team)) {
            return back()->withErrors(['registration' => 'Отменить регистрацию может только капитан команды.']);
        }

        $service->cancelByTeam($event, $team, $user);

        return redirect()->route('events.show', $event)->with('success', 'Регистрация команды на мероприятие отменена.');
    }

    public function exclude(
        ExcludeTeamFromEventRequest $request,
        Event $event,
        EventRegistration $registration,
        EventRegistrationService $service
    ): RedirectResponse {
        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        $service->excludeByAdmin($registration, $request->user(), trim($request->validated('exclude_reason')));

        return redirect()->route('events.show', $event)->with('success', 'Команда исключена из списка участников мероприятия.');
    }
}
