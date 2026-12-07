<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;

class WaitlistService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * Promote eligible teams in FIFO order (must be called inside an open DB transaction
     * after locking the Event row).
     */
    public function promote(Event $event): void
    {
        $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->first();
        if (! $lockedEvent || $lockedEvent->status !== EventStatus::RegistrationOpen) {
            return;
        }

        // Canonical lock order: events -> event_registrations -> teams -> users -> team_memberships
        $registrations = EventRegistration::where('event_id', $lockedEvent->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
            ->orderBy('event_id')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $occupied = $registrations
            ->where('status', RegistrationStatus::Confirmed)
            ->sum('people_count');

        $available = max(0, $lockedEvent->max_participants - $occupied);
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        $waitlist = $registrations
            ->where('status', RegistrationStatus::Waitlist)
            ->sortBy([
                ['waitlisted_at', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        foreach ($waitlist as $reg) {
            if ($available < $minTeamSize) {
                break;
            }

            $team = Team::whereKey($reg->team_id)->lockForUpdate()->first();
            if (! $team || $team->isDisbanded()) {
                continue;
            }

            $memberships = $team->activeMemberships()->with('user')->orderBy('id')->lockForUpdate()->get();
            $size = $memberships->count();

            if ($size < $minTeamSize || $size > $available) {
                continue;
            }

            if ($this->hasTimeConflict($team->id, $lockedEvent)) {
                continue;
            }

            $reg->status = RegistrationStatus::Confirmed;
            $reg->people_count = $size;
            $reg->queue_position = null;
            $reg->save();

            EventRegistrationMember::where('event_registration_id', $reg->id)->delete();
            foreach ($memberships as $m) {
                EventRegistrationMember::create([
                    'event_registration_id' => $reg->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user->name,
                    'email' => $m->user->email,
                    'phone' => $m->user->phone,
                ]);
            }

            $available -= $size;

            $this->notifications->notifyTeamMembers(
                $team,
                'Регистрация на мероприятие подтверждена',
                "Команда «{$team->name}» переведена из листа ожидания в основной состав мероприятия «{$lockedEvent->title}».",
                route('events.show', $lockedEvent)
            );

            $this->audit->log(
                null,
                'waitlist.promoted',
                $reg,
                ['status' => RegistrationStatus::Waitlist->value],
                ['status' => RegistrationStatus::Confirmed->value, 'people_count' => $size],
                'Система (лист ожидания)'
            );
        }

        // Recalculate remaining queue positions
        $remaining = EventRegistration::where('event_id', $lockedEvent->id)
            ->where('status', RegistrationStatus::Waitlist)
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $pos = 1;
        foreach ($remaining as $rem) {
            if ($rem->queue_position !== $pos) {
                $rem->queue_position = $pos;
                $rem->save();
            }
            $pos++;
        }
    }

    public function hasTimeConflict(int $teamId, Event $targetEvent): bool
    {
        return EventRegistration::where('team_id', $teamId)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
            ->where('event_id', '!=', $targetEvent->id)
            ->whereHas('event', function ($q) use ($targetEvent) {
                $q->where('status', '!=', EventStatus::Cancelled->value)
                    ->where('starts_at', '<', $targetEvent->ends_at)
                    ->where('ends_at', '>', $targetEvent->starts_at);
            })
            ->exists();
    }
}
