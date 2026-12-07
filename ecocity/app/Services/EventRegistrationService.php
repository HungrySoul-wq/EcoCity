<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventRegistrationService
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function register(Event $event, Team $team, User $captain, bool $joinWaitlist = false): EventRegistration
    {
        return DB::transaction(function () use ($event, $team, $captain, $joinWaitlist): EventRegistration {
            // Canonical lock order: events -> event_registrations -> teams -> users -> team_memberships
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $eventRegistrations = EventRegistration::where('event_id', $lockedEvent->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->orderBy('event_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $memberships = $lockedTeam->activeMemberships()->with('user')->orderBy('id')->lockForUpdate()->get();

            if ($lockedTeam->isDisbanded()) {
                throw ValidationException::withMessages(['registration' => 'Расформированная команда не может регистрироваться.']);
            }

            if ($lockedEvent->status !== EventStatus::RegistrationOpen) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.registration_closed', ['event' => $lockedEvent->title]),
                ]);
            }

            $now = now('UTC');
            if ($now->lt($lockedEvent->registration_starts_at)) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.registration_not_started', [
                        'event' => $lockedEvent->title,
                        'datetime' => DateTimeHelper::format($lockedEvent->registration_starts_at),
                    ]),
                ]);
            }

            if ($now->gt($lockedEvent->registration_ends_at)) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.registration_closed', ['event' => $lockedEvent->title]),
                ]);
            }

            if ($eventRegistrations->firstWhere('team_id', $lockedTeam->id)) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.duplicate_registration', ['team' => $lockedTeam->name]),
                ]);
            }

            $minSize = (int) config('ecocity.min_team_size', 2);
            $teamSize = $memberships->count();
            if ($teamSize < $minSize) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.min_team_size', ['min' => $minSize]),
                ]);
            }

            // Check overlapping events for this team
            $conflict = EventRegistration::where('team_id', $lockedTeam->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->where('event_id', '!=', $lockedEvent->id)
                ->whereHas('event', function ($q) use ($lockedEvent) {
                    $q->where('status', '!=', EventStatus::Cancelled->value)
                        ->where('starts_at', '<', $lockedEvent->ends_at)
                        ->where('ends_at', '>', $lockedEvent->starts_at);
                })
                ->with('event')
                ->first();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.time_conflict', [
                        'team' => $lockedTeam->name,
                        'event' => $conflict->event->title,
                    ]),
                ]);
            }

            $occupied = $eventRegistrations
                ->where('status', RegistrationStatus::Confirmed)
                ->sum('people_count');
            $available = max(0, $lockedEvent->max_participants - $occupied);

            if ($teamSize <= $available) {
                $reg = new EventRegistration([
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'registered_by' => $captain->id,
                    'people_count' => $teamSize,
                ]);
                $reg->status = RegistrationStatus::Confirmed;
                $reg->save();

                foreach ($memberships as $m) {
                    EventRegistrationMember::create([
                        'event_registration_id' => $reg->id,
                        'user_id' => $m->user_id,
                        'name' => $m->user->name,
                        'email' => $m->user->email,
                        'phone' => $m->user->phone,
                    ]);
                }

                $this->notifications->notifyTeamMembers(
                    $lockedTeam,
                    'Команда зарегистрирована на мероприятие',
                    "Команда «{$lockedTeam->name}» зарегистрирована на мероприятие «{$lockedEvent->title}» ({$teamSize} чел.).",
                    route('events.show', $lockedEvent)
                );

                $this->audit->log($captain, 'event.team_registered', $reg, null, [
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'status' => 'confirmed',
                    'people_count' => $teamSize,
                ]);

                return $reg;
            }

            if (! $joinWaitlist) {
                throw ValidationException::withMessages([
                    'registration' => __('ecocity.insufficient_seats', [
                        'required' => $teamSize,
                        'available' => $available,
                    ]),
                ]);
            }

            $maxQueue = (int) ($eventRegistrations->where('status', RegistrationStatus::Waitlist)->max('queue_position') ?? 0);
            $reg = new EventRegistration([
                'event_id' => $lockedEvent->id,
                'team_id' => $lockedTeam->id,
                'registered_by' => $captain->id,
                'people_count' => $teamSize,
                'waitlisted_at' => $now,
                'queue_position' => $maxQueue + 1,
            ]);
            $reg->status = RegistrationStatus::Waitlist;
            $reg->save();

            $this->notifications->notifyTeamMembers(
                $lockedTeam,
                'Команда добавлена в лист ожидания',
                "Команда «{$lockedTeam->name}» поставлена в лист ожидания (позиция #{$reg->queue_position}) на мероприятие «{$lockedEvent->title}».",
                route('events.show', $lockedEvent)
            );

            $this->audit->log($captain, 'event.team_waitlisted', $reg, null, [
                'event_id' => $lockedEvent->id,
                'team_id' => $lockedTeam->id,
                'queue_position' => $reg->queue_position,
            ]);

            return $reg;
        }, 3);
    }

    public function cancelByTeam(Event $event, Team $team, User $captain): void
    {
        DB::transaction(function () use ($event, $team, $captain): void {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedEvent->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                throw ValidationException::withMessages(['registration' => 'Отмена регистрации на текущем этапе мероприятия невозможна.']);
            }

            $reg = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('team_id', $team->id)
                ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $reg) {
                throw ValidationException::withMessages(['registration' => 'Активная регистрация команды на это мероприятие не найдена.']);
            }

            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now('UTC');
            $reg->queue_position = null;
            $reg->save();

            EventRegistrationMember::where('event_registration_id', $reg->id)->delete();

            $this->notifications->notifyTeamMembers(
                $team,
                'Регистрация на мероприятие отменена',
                "Капитан отменил участие команды «{$team->name}» в мероприятии «{$lockedEvent->title}».",
                route('events.show', $lockedEvent)
            );

            $this->audit->log($captain, 'event.registration_cancelled_by_team', $reg);

            if ($wasConfirmed) {
                $this->waitlistService->promote($lockedEvent);
            } else {
                // Re-index waitlist positions
                $this->waitlistService->promote($lockedEvent);
            }
        }, 3);
    }

    public function excludeByAdmin(EventRegistration $registration, User $admin, string $reason): void
    {
        DB::transaction(function () use ($registration, $admin, $reason): void {
            $lockedEvent = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $lockedReg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $lockedReg->status->isActive()) {
                throw ValidationException::withMessages(['registration' => 'Регистрация уже не активна.']);
            }

            $team = Team::findOrFail($lockedReg->team_id);

            $lockedReg->status = RegistrationStatus::ExcludedByAdmin;
            $lockedReg->exclude_reason = $reason;
            $lockedReg->cancelled_at = now('UTC');
            $lockedReg->queue_position = null;
            $lockedReg->save();

            EventRegistrationMember::where('event_registration_id', $lockedReg->id)->delete();

            $this->notifications->notifyTeamMembers(
                $team,
                'Команда исключена из мероприятия',
                "Администратор исключил команду «{$team->name}» из мероприятия «{$lockedEvent->title}». Причина: {$reason}",
                route('events.show', $lockedEvent)
            );

            $this->audit->log($admin, 'event.team_excluded', $lockedReg, null, ['reason' => $reason]);

            $this->waitlistService->promote($lockedEvent);
        }, 3);
    }
}
