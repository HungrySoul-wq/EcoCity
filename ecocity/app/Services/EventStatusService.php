<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendEventCancellationEmails;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventStatusService
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
        private readonly StatisticsService $statistics,
    ) {}

    public function changeStatus(Event $event, EventStatus $targetStatus, ?User $actor = null, ?string $comment = null): Event
    {
        return DB::transaction(function () use ($event, $targetStatus, $actor, $comment): Event {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $lockedEvent->status;

            if (! $fromStatus->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => __('ecocity.invalid_status_transition', [
                        'from' => $fromStatus->label(),
                        'to' => $targetStatus->label(),
                    ]),
                ]);
            }

            if ($targetStatus === EventStatus::Cancelled && empty(trim((string) $comment))) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Укажите причину отмены мероприятия.',
                ]);
            }

            if ($targetStatus === EventStatus::Draft) {
                $hasActiveRegs = EventRegistration::where('event_id', $lockedEvent->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                    ->exists();
                if ($hasActiveRegs) {
                    throw ValidationException::withMessages([
                        'status' => 'Нельзя вернуть мероприятие в черновик, пока есть активные регистрации или лист ожидания.',
                    ]);
                }
            }

            if ($targetStatus === EventStatus::RegistrationOpen && $lockedEvent->registration_ends_at->isPast()) {
                throw ValidationException::withMessages([
                    'status' => 'Невозможно открыть регистрацию: время окончания регистрации уже прошло. Обновите сроки в редактировании.',
                ]);
            }

            $lockedEvent->status = $targetStatus;
            if ($targetStatus === EventStatus::Cancelled) {
                $lockedEvent->cancel_reason = trim((string) $comment);
            }
            if ($actor) {
                $lockedEvent->updated_by = $actor->id;
            }
            $lockedEvent->save();

            EventStatusHistory::create([
                'event_id' => $lockedEvent->id,
                'actor_id' => $actor?->id,
                'from_status' => $fromStatus->value,
                'to_status' => $targetStatus->value,
                'comment' => $comment ? trim($comment) : null,
            ]);

            if ($targetStatus === EventStatus::RegistrationClosed) {
                $expiredWaitlist = EventRegistration::where('event_id', $lockedEvent->id)
                    ->where('status', RegistrationStatus::Waitlist)
                    ->with('team.activeCaptainMembership')
                    ->lockForUpdate()
                    ->get();

                foreach ($expiredWaitlist as $reg) {
                    $reg->status = RegistrationStatus::WaitlistExpired;
                    $reg->queue_position = null;
                    $reg->save();

                    $capId = $reg->team?->activeCaptainMembership?->user_id;
                    if ($capId) {
                        $this->notifications->notifyUser(
                            $capId,
                            'Регистрация на мероприятие закрыта',
                            "Регистрация на мероприятие «{$lockedEvent->title}» завершена. К сожалению, свободных мест для команды «{$reg->team->name}» не освободилось.",
                            route('events.show', $lockedEvent)
                        );
                    }
                }
            }

            if ($targetStatus === EventStatus::Cancelled) {
                $activeRegs = EventRegistration::where('event_id', $lockedEvent->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
                    ->with(['team.activeMemberships.user', 'members'])
                    ->lockForUpdate()
                    ->get();

                $emailRecipients = [];
                foreach ($activeRegs as $reg) {
                    $reg->status = RegistrationStatus::CancelledEvent;
                    $reg->cancelled_at = now('UTC');
                    $reg->queue_position = null;
                    $reg->save();

                    if ($reg->team) {
                        $this->notifications->notifyTeamMembers(
                            $reg->team,
                            'Мероприятие отменено',
                            "Мероприятие «{$lockedEvent->title}» отменено. Причина: {$lockedEvent->cancel_reason}",
                            route('events.show', $lockedEvent)
                        );
                    }

                    foreach ($reg->members as $snap) {
                        $emailRecipients[$snap->email] = [
                            'email' => $snap->email,
                            'name' => $snap->name,
                            'team_name' => $reg->team?->name ?? 'Команда',
                        ];
                    }
                    if ($reg->members->isEmpty() && $reg->team) {
                        foreach ($reg->team->activeMemberships as $m) {
                            $emailRecipients[$m->user->email] = [
                                'email' => $m->user->email,
                                'name' => $m->user->name,
                                'team_name' => $reg->team->name,
                            ];
                        }
                    }
                }

                if (! empty($emailRecipients)) {
                    SendEventCancellationEmails::dispatch($lockedEvent->id, array_values($emailRecipients));
                }
            }

            if ($targetStatus === EventStatus::RegistrationOpen && $fromStatus === EventStatus::RegistrationClosed) {
                $this->waitlistService->promote($lockedEvent);
            }

            if ($targetStatus === EventStatus::Completed || $fromStatus === EventStatus::Completed) {
                $this->statistics->invalidate();
            }

            $this->audit->log(
                $actor,
                'event.status_changed',
                $lockedEvent,
                ['status' => $fromStatus->value],
                ['status' => $targetStatus->value, 'comment' => $comment]
            );

            return $lockedEvent;
        }, 3);
    }
}
