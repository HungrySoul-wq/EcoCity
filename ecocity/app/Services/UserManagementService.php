<?php

namespace App\Services;

use App\Enums\MembershipEndReason;
use App\Enums\UserRole;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\PhoneNumberNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly TeamMembershipService $teamMembershipService
    ) {}

    public function buildFilteredQuery(array $filters = []): Builder
    {
        $query = User::query()
            ->with([
                'activeMembership.team',
            ]);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $phoneTokens = PhoneNumberNormalizer::searchTokens($search);

            $query->where(function (Builder $builder) use ($search, $phoneTokens): void {
                $builder
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');

                foreach ($phoneTokens as $token) {
                    $builder->orWhere('phone', 'like', '%'.$token.'%');
                }
            });
        }

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->whereNull('blocked_at');
        } elseif (($filters['status'] ?? null) === 'blocked') {
            $query->whereNotNull('blocked_at');
        }

        if (($filters['team_filter'] ?? null) === 'in_team') {
            $query->whereHas('activeMembership');
        } elseif (($filters['team_filter'] ?? null) === 'no_team') {
            $query->whereDoesntHave('activeMembership');
        }

        if (! empty($filters['team_id'])) {
            $teamId = (int) $filters['team_id'];

            $query->whereHas(
                'activeMembership',
                fn (Builder $builder) => $builder->where('team_id', $teamId)
            );
        }

        $sort = ($filters['sort'] ?? 'name') === 'created_at' ? 'created_at' : 'name';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction);
    }

    public function paginate(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->buildFilteredQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $userId): User
    {
        return User::query()
            ->with([
                'activeMembership.team',
                'memberships.team',
            ])
            ->findOrFail($userId);
    }

    public function block(
        User $target,
        User $actor,
        string $reason
    ): User {
        return DB::transaction(function () use (
            $target,
            $actor,
            $reason
        ) {
            if ($target->isAdmin()) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_admin_cannot_be_blocked'),
                ]);
            }

            if ($target->is($actor)) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_self_block_forbidden'),
                ]);
            }

            $reason = trim($reason);

            $membership = TeamMembership::query()
                ->where('user_id', $target->id)
                ->whereNull('ended_at')
                ->first();

            if ($membership !== null) {
                $this->teamMembershipService->endMembership(
                    $membership,
                    $actor,
                    MembershipEndReason::BLOCKED,
                    $reason
                );
            }

            $lockedUsers = $this->lockUsers([
                $target->id,
                $actor->id,
            ]);

            $lockedUser = $lockedUsers->get((int) $target->id);

            if ($lockedUser === null) {
                throw ValidationException::withMessages([
                    'user' => 'Пользователь не найден.',
                ]);
            }

            if ($lockedUser->isAdmin()) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_admin_cannot_be_blocked'),
                ]);
            }

            if ($lockedUser->is($actor)) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_self_block_forbidden'),
                ]);
            }

            if ($lockedUser->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_already_blocked'),
                ]);
            }

            $hasActiveMembership = TeamMembership::query()
                ->where('user_id', $lockedUser->id)
                ->whereNull('ended_at')
                ->exists();

            if ($hasActiveMembership) {
                throw ValidationException::withMessages([
                    'user' => 'Состав команды изменился. Повторите блокировку пользователя.',
                ]);
            }

            $oldValues = [
                'blocked_at' => null,
                'blocked_reason' => null,
            ];

            $lockedUser->forceFill([
                'blocked_at' => now(),
                'blocked_reason' => $reason,
            ])->save();

            $this->auditLog->recordChanges(
                action: 'user.blocked',
                subject: $lockedUser,
                oldValues: $oldValues,
                newValues: [
                    'blocked_at' => $lockedUser->blocked_at?->toISOString(),
                    'blocked_reason' => $lockedUser->blocked_reason,
                ],
                actorId: $actor->id,
            );

            return $lockedUser->refresh();
        }, 3);
    }

    public function unblock(
        User $target,
        User $actor
    ): User {
        return DB::transaction(function () use ($target, $actor) {
            $lockedUsers = $this->lockUsers([
                $target->id,
                $actor->id,
            ]);

            $lockedUser = $lockedUsers->get((int) $target->id);

            if ($lockedUser === null) {
                throw ValidationException::withMessages([
                    'user' => 'Пользователь не найден.',
                ]);
            }

            if (! $lockedUser->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => __('messages.user_not_blocked'),
                ]);
            }

            $oldValues = [
                'blocked_at' => $lockedUser->blocked_at?->toISOString(),
                'blocked_reason' => $lockedUser->blocked_reason,
            ];

            $lockedUser->forceFill([
                'blocked_at' => null,
                'blocked_reason' => null,
            ])->save();

            $this->auditLog->recordChanges(
                action: 'user.unblocked',
                subject: $lockedUser,
                oldValues: $oldValues,
                newValues: [
                    'blocked_at' => null,
                    'blocked_reason' => null,
                ],
                actorId: $actor->id,
            );

            return $lockedUser->refresh();
        }, 3);
    }

    public function statistics(): array
    {
        return [
            'total' => User::query()->count(),
            'active' => User::query()
                ->whereNull('blocked_at')
                ->count(),
            'blocked' => User::query()
                ->whereNotNull('blocked_at')
                ->count(),
            'administrators' => User::query()
                ->where('role', UserRole::ADMIN->value)
                ->count(),
        ];
    }

    private function lockUsers(array $userIds): Collection
    {
        $userIds = collect($userIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $userIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }
}
