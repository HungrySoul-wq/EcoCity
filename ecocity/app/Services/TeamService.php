<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamService
{
    public function __construct(private AuditService $auditService)
    {
    }

    public function createTeam(User $captain, array $data): Team
    {
        return DB::transaction(function () use ($captain, $data) {
            $team = Team::create([
                'captain_id' => $captain->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
                'motto' => $data['motto'] ?? null,
                'max_members' => $data['max_members'] ?? 10,
                'total_eco_points' => $captain->eco_points,
            ]);

            $team->members()->attach($captain->id, [
                'member_role' => 'captain',
                'joined_at' => now(),
            ]);

            $this->auditService->log($captain->id, 'team.created', Team::class, $team->id);

            return $team;
        });
    }

    public function joinTeam(Team $team, User $user): void
    {
        DB::transaction(function () use ($team, $user) {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->members()->where('users.id', $user->id)->exists()) {
                throw new DomainException('Вы уже состоите в этой команде.');
            }

            if ($lockedTeam->members()->count() >= $lockedTeam->max_members) {
                throw new DomainException('В команде достигнут лимит участников.');
            }

            $lockedTeam->members()->attach($user->id, [
                'member_role' => 'member',
                'joined_at' => now(),
            ]);

            $lockedTeam->increment('total_eco_points', $user->eco_points);

            $this->auditService->log($user->id, 'team.joined', Team::class, $lockedTeam->id);
        });
    }

    public function leaveTeam(Team $team, User $user): void
    {
        DB::transaction(function () use ($team, $user) {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->captain_id === $user->id) {
                throw new DomainException('Капитан не может покинуть команду.');
            }

            if (! $lockedTeam->members()->where('users.id', $user->id)->exists()) {
                throw new DomainException('Вы не являетесь участником этой команды.');
            }

            $lockedTeam->members()->detach($user->id);
            $newTotal = max(0, $lockedTeam->total_eco_points - $user->eco_points);
            $lockedTeam->update(['total_eco_points' => $newTotal]);

            $this->auditService->log($user->id, 'team.left', Team::class, $lockedTeam->id);
        });
    }
}
