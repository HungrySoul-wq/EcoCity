<?php

namespace App\Services;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
    public function upcomingForHome(int $limit = 3): Collection
    {
        return Event::query()
            ->with('direction')
            ->withSum('confirmedRegistrations as occupied_places', 'people_count')
            ->where(function (Builder $query): void {
                $query
                    ->where('status', EventStatus::REGISTRATION_OPEN->value)
                    ->orWhere(function (Builder $sub): void {
                        $sub->where('status', EventStatus::REGISTRATION_CLOSED->value)
                            ->where('starts_at', '>', now());
                    });
            })
            ->orderByRaw(
                'CASE WHEN status = ? THEN 0 ELSE 1 END ASC',
                [EventStatus::REGISTRATION_OPEN->value]
            )
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function paginate(
        array $filters = [],
        bool $includeDrafts = false,
        int $perPage = 9
    ): LengthAwarePaginator {
        $query = Event::query()
            ->with('direction')
            ->withSum('confirmedRegistrations as occupied_places', 'people_count')
            ->withCount([
                'registrations as confirmed_registrations_count' => function (Builder $builder): void {
                    $builder->where('status', EventRegistrationStatus::CONFIRMED->value);
                },
                'registrations as waitlist_count' => function (Builder $builder): void {
                    $builder->where('status', EventRegistrationStatus::WAITLIST->value);
                },
            ]);

        if (! $includeDrafts) {
            $query->whereNotIn('status', [
                EventStatus::DRAFT->value,
            ]);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['direction_id'])) {
            $query->where('direction_id', (int) $filters['direction_id']);
        }

        if (! empty($filters['status'])) {
            if ($includeDrafts || $filters['status'] !== EventStatus::DRAFT->value) {
                $query->where('status', $filters['status']);
            }
        }

        if (! empty($filters['date_from'])) {
            $from = DateTimeHelper::parseFromDisplay($filters['date_from'].' 00:00:00');
            $query->where('starts_at', '>=', $from);
        }

        if (! empty($filters['date_to'])) {
            $to = DateTimeHelper::parseFromDisplay($filters['date_to'].' 23:59:59');
            $query->where('starts_at', '<=', $to);
        }

        if (($filters['availability'] ?? null) === 'available') {
            $query->whereRaw(
                'max_participants > (
                    SELECT COALESCE(SUM(er.people_count), 0)
                    FROM event_registrations er
                    WHERE er.event_id = events.id
                    AND er.status = ?
                )',
                [EventRegistrationStatus::CONFIRMED->value]
            );
        }

        $sort = $filters['sort'] ?? 'date';

        if ($sort === 'free_spaces') {
            $query->orderByRaw(
                '(
                    events.max_participants - (
                        SELECT COALESCE(SUM(er.people_count), 0)
                        FROM event_registrations er
                        WHERE er.event_id = events.id
                        AND er.status = ?
                    )
                ) DESC',
                [EventRegistrationStatus::CONFIRMED->value]
            );
        } else {
            $nowUtc = now()->format('Y-m-d H:i:s');
            $query->orderByRaw(
                'CASE WHEN ends_at >= ? THEN 0 ELSE 1 END ASC,
                 CASE WHEN ends_at >= ? THEN starts_at ELSE NULL END ASC,
                 CASE WHEN ends_at < ? THEN starts_at ELSE NULL END DESC',
                [$nowUtc, $nowUtc, $nowUtc]
            );
        }

        return $query
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(
        int $eventId,
        bool $includeDrafts = false
    ): Event {
        $query = Event::query()
            ->with([
                'direction',
                'creator',
                'updater',
                'statusHistories.actor',
                'registrations.team',
                'registrations.members.attendance.marker',
            ]);

        if (! $includeDrafts) {
            $query->where('status', '!=', EventStatus::DRAFT->value);
        }

        return $query->findOrFail($eventId);
    }

    public function create(array $data, User $actor): Event
    {
        return DB::transaction(function () use ($data, $actor) {
            $event = Event::query()->create([
                ...$this->prepareData($data),
                'status' => EventStatus::DRAFT->value,
                'version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $event->statusHistories()->create([
                'from_status' => null,
                'to_status' => EventStatus::DRAFT->value,
                'actor_id' => $actor->id,
                'comment' => 'Мероприятие создано.',
                'created_at' => now(),
            ]);

            app(AuditLogService::class)->recordCreation(
                action: 'event.created',
                subject: $event,
                newValues: [
                    'name' => $event->name,
                    'status' => $event->status,
                    'starts_at' => $event->starts_at?->toISOString(),
                ],
                actorId: $actor->id,
            );

            return $event->refresh()->load('direction');
        });
    }

    public function update(
        Event $event,
        array $data,
        User $actor,
        int $expectedVersion
    ): Event {
        return DB::transaction(function () use (
            $event,
            $data,
            $actor,
            $expectedVersion
        ) {
            $lockedEvent = Event::query()
                ->lockForUpdate()
                ->findOrFail($event->id);

            if ((int) $lockedEvent->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'version' => __('messages.event_optimistic_lock'),
                ]);
            }

            if (in_array($lockedEvent->status, [
                EventStatus::COMPLETED->value,
                EventStatus::CANCELLED->value,
            ], true)) {
                throw ValidationException::withMessages([
                    'event' => 'Нельзя редактировать завершённое или отменённое мероприятие.',
                ]);
            }

            $oldValues = $lockedEvent->only([
                'name',
                'direction_id',
                'description',
                'starts_at',
                'ends_at',
                'address',
                'max_participants',
                'registration_starts_at',
                'registration_ends_at',
                'image_card_path',
                'image_full_path',
            ]);

            $prepared = $this->prepareData($data, $lockedEvent);
            $occupied = $this->occupiedPlaces($lockedEvent);

            if (in_array($lockedEvent->status, [
                EventStatus::REGISTRATION_OPEN->value,
                EventStatus::REGISTRATION_CLOSED->value,
            ], true)) {
                if ((int) $prepared['max_participants'] < $occupied) {
                    throw ValidationException::withMessages([
                        'max_participants' => "Нельзя установить лимит ниже числа занятых мест ({$occupied}).",
                    ]);
                }

                if (
                    $lockedEvent->status === EventStatus::REGISTRATION_CLOSED->value
                    && (
                        $lockedEvent->starts_at->ne($prepared['starts_at'])
                        || $lockedEvent->ends_at->ne($prepared['ends_at'])
                        || (int) $lockedEvent->max_participants !== (int) $prepared['max_participants']
                    )
                ) {
                    throw ValidationException::withMessages([
                        'event' => 'После закрытия регистрации нельзя изменять дату, время и максимальное количество участников.',
                    ]);
                }
            }

            $detailsChanged = $lockedEvent->starts_at->ne($prepared['starts_at'])
                || $lockedEvent->ends_at->ne($prepared['ends_at'])
                || $lockedEvent->address !== $prepared['address'];

            $lockedEvent->fill([
                ...$prepared,
                'updated_by' => $actor->id,
                'version' => $lockedEvent->version + 1,
            ]);

            $lockedEvent->save();

            $newValues = $lockedEvent->only(array_keys($oldValues));

            app(AuditLogService::class)->recordChanges(
                action: 'event.updated',
                subject: $lockedEvent,
                oldValues: $oldValues,
                newValues: $newValues,
                actorId: $actor->id,
            );

            if ($detailsChanged) {
                $this->notifyConfirmedParticipants($lockedEvent);
            }

            if (
                (int) $lockedEvent->max_participants > $occupied
                && $lockedEvent->status === EventStatus::REGISTRATION_OPEN->value
            ) {
                app(WaitlistService::class)->promote($lockedEvent);
            }

            return $lockedEvent->refresh()->load('direction');
        });
    }

    public function deleteDraft(Event $event, User $actor): void
    {
        DB::transaction(function () use ($event, $actor): void {
            $lockedEvent = Event::query()
                ->lockForUpdate()
                ->findOrFail($event->id);

            if ($lockedEvent->status !== EventStatus::DRAFT->value) {
                throw ValidationException::withMessages([
                    'event' => 'Удалять можно только мероприятия в статусе «Черновик».',
                ]);
            }

            if ($lockedEvent->registrations()->exists()) {
                throw ValidationException::withMessages([
                    'event' => 'Нельзя удалить мероприятие, у которого уже есть регистрации.',
                ]);
            }

            $cardPath = $lockedEvent->image_card_path;
            $fullPath = $lockedEvent->image_full_path;

            app(AuditLogService::class)->recordDeletion(
                action: 'event.deleted',
                subject: $lockedEvent,
                oldValues: $lockedEvent->toArray(),
                actorId: $actor->id,
            );

            $lockedEvent->delete();

            if ($cardPath !== null || $fullPath !== null) {
                DB::afterCommit(function () use ($cardPath, $fullPath): void {
                    app(EventImageService::class)->delete($cardPath, $fullPath);
                });
            }
        });
    }

    public function occupiedPlaces(Event $event): int
    {
        if (isset($event->occupied_places)) {
            return (int) $event->occupied_places;
        }

        return (int) $event->registrations()
            ->where('status', EventRegistrationStatus::CONFIRMED->value)
            ->sum('people_count');
    }

    public function freePlaces(Event $event): int
    {
        return max(
            0,
            (int) $event->max_participants - $this->occupiedPlaces($event)
        );
    }

    private function notifyConfirmedParticipants(Event $event): void
    {
        $registrations = $event->registrations()
            ->where('status', EventRegistrationStatus::CONFIRMED->value)
            ->with(['team.activeMemberships.user'])
            ->get();

        $recipients = collect();

        foreach ($registrations as $registration) {
            foreach ($registration->team?->activeMemberships ?? [] as $membership) {
                if ($membership->user !== null) {
                    $recipients->push($membership->user);
                }
            }
        }

        if ($recipients->isEmpty()) {
            return;
        }

        app(NotificationService::class)->notifyMany(
            recipients: $recipients,
            type: 'event.details.changed',
            title: 'Изменены детали мероприятия',
            message: 'Для мероприятия «'.$event->name.'» изменены дата, время или место проведения.',
            data: [
                'event_id' => $event->id,
                'starts_at' => DateTimeHelper::format($event->starts_at),
                'address' => $event->address,
            ],
            subject: $event,
        );
    }

    private function prepareData(array $data, ?Event $existing = null): array
    {
        $prepared = [
            'name' => trim($data['name']),
            'direction_id' => (int) $data['direction_id'],
            'description' => trim($data['description']),
            'starts_at' => $this->toUtc($data['starts_at']),
            'ends_at' => $this->toUtc($data['ends_at']),
            'address' => trim($data['address']),
            'max_participants' => (int) $data['max_participants'],
            'registration_starts_at' => $this->toUtc($data['registration_starts_at']),
            'registration_ends_at' => $this->toUtc($data['registration_ends_at']),
        ];

        if (array_key_exists('image_card_path', $data)) {
            $prepared['image_card_path'] = $data['image_card_path'];
        } elseif ($existing !== null) {
            $prepared['image_card_path'] = $existing->image_card_path;
        }

        if (array_key_exists('image_full_path', $data)) {
            $prepared['image_full_path'] = $data['image_full_path'];
        } elseif ($existing !== null) {
            $prepared['image_full_path'] = $existing->image_full_path;
        }

        return $prepared;
    }

    private function toUtc(Carbon|string $value): Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy()->utc();
        }

        return DateTimeHelper::parseFromDisplay($value);
    }
}
