<?php

namespace App\Services;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventRegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventAttendanceService
{
    public function save(
        Event $event,
        array $attendance,
        User $administrator
    ): int {
        return DB::transaction(function () use (
            $event,
            $attendance,
            $administrator
        ) {
            $lockedEvent = Event::query()
                ->lockForUpdate()
                ->findOrFail($event->id);

            if ($lockedEvent->status !== EventStatus::COMPLETED->value) {
                throw ValidationException::withMessages([
                    'event' => 'Отмечать посещаемость можно только для завершённого мероприятия.',
                ]);
            }

            if (now()->greaterThan($lockedEvent->ends_at->copy()->addDays(7))) {
                throw ValidationException::withMessages([
                    'attendance' => 'Срок изменения посещаемости истёк. Доступен только просмотр.',
                ]);
            }

            $members = EventRegistrationMember::query()
                ->whereHas('registration', function ($query) use ($lockedEvent) {
                    $query
                        ->where('event_id', $lockedEvent->id)
                        ->where('status', EventRegistrationStatus::CONFIRMED->value);
                })
                ->lockForUpdate()
                ->get();

            $memberIds = $members
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            $submittedIds = collect(array_keys($attendance))
                ->map(fn ($id) => (string) $id)
                ->sort()
                ->values()
                ->all();

            if ($memberIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'attendance' => 'Список участников изменился или содержит посторонние записи. Обновите страницу.',
                ]);
            }

            foreach ($attendance as $memberId => $attended) {
                if (! is_bool($attended) && ! in_array($attended, [0, 1, '0', '1'], true)) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Для каждого участника необходимо передать корректную отметку присутствия.',
                    ]);
                }

                $member = $members->firstWhere('id', (int) $memberId);

                if ($member === null) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Участник не относится к этому мероприятию.',
                    ]);
                }

                EventAttendance::query()->updateOrCreate(
                    [
                        'event_registration_member_id' => $member->id,
                    ],
                    [
                        'attended' => (bool) $attended,
                        'marked_by' => $administrator->id,
                        'marked_at' => now(),
                    ]
                );
            }

            Cache::forget(DashboardStatisticsService::CACHE_KEY);

            app(AuditLogService::class)->record(
                action: 'event.attendance.saved',
                subject: $lockedEvent,
                newValues: [
                    'participants_count' => count($attendance),
                    'attended_count' => collect($attendance)
                        ->filter(fn ($value) => (bool) $value)
                        ->count(),
                ],
                actorId: $administrator->id,
            );

            return count($attendance);
        });
    }

    public function isEditable(Event $event): bool
    {
        return $event->status === EventStatus::COMPLETED->value
            && now()->lessThanOrEqualTo(
                $event->ends_at->copy()->addDays(7)
            );
    }

    public function participants(Event $event)
    {
        return EventRegistrationMember::query()
            ->with([
                'registration.team',
                'attendance.marker',
            ])
            ->whereHas('registration', function ($query) use ($event) {
                $query
                    ->where('event_id', $event->id)
                    ->where('status', EventRegistrationStatus::CONFIRMED->value);
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
