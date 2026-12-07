<?php

namespace App\Services;

use App\Enums\TeamApplicationStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\TeamNameNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamMembershipService
{
    public function __construct(
        private readonly TeamEventCompositionService $compositionService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
        private readonly StatisticsService $statistics,
    ) {}

    public function createTeam(User $creator, string $name, ?string $description): Team
    {
        return DB::transaction(function () use ($creator, $name, $description): Team {
            $lockedCreator = User::whereKey($creator->id)->lockForUpdate()->firstOrFail();

            if ($lockedCreator->activeMembership()->exists()) {
                $existing = $lockedCreator->currentTeam();
                throw ValidationException::withMessages([
                    'name' => __('ecocity.already_in_team', ['team' => $existing?->name ?? '']),
                ]);
            }

            $normalized = TeamNameNormalizer::normalize($name);
            $duplicate = Team::whereNull('disbanded_at')
                ->where('active_name_key', $normalized)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'Команда с таким названием уже существует.',
                ]);
            }

            $team = Team::create([
                'name' => trim(preg_replace('/\s+/u', ' ', $name) ?? $name),
                'description' => $description,
                'created_by' => $lockedCreator->id,
            ]);

            TeamMembership::create([
                'team_id' => $team->id,
                'user_id' => $lockedCreator->id,
                'is_captain' => true,
                'joined_at' => now('UTC'),
            ]);

            // Cancel all pending join requests of this user
            TeamJoinRequest::where('user_id', $lockedCreator->id)
                ->where('status', TeamApplicationStatus::Pending)
                ->update([
                    'status' => TeamApplicationStatus::Cancelled->value,
                    'reviewed_at' => now('UTC'),
                ]);

            $this->audit->log($lockedCreator, 'team.created', $team, null, ['name' => $team->name]);
            $this->statistics->invalidate();

            return $team;
        }, 3);
    }

    public function addMemberToTeam(Team $team, User $user, ?User $actor = null): TeamMembership
    {
        $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
        $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

        if ($lockedTeam->isDisbanded()) {
            throw ValidationException::withMessages(['team' => 'Команда расформирована.']);
        }

        if ($lockedUser->activeMembership()->exists()) {
            $existing = $lockedUser->currentTeam();
            throw ValidationException::withMessages([
                'user' => __('ecocity.already_in_team', ['team' => $existing?->name ?? '']),
            ]);
        }

        $activeMemberships = $lockedTeam->activeMemberships()->orderBy('id')->lockForUpdate()->get();
        $maxSize = (int) config('ecocity.max_team_size', 10);
        if ($activeMemberships->count() >= $maxSize) {
            throw ValidationException::withMessages([
                'team' => __('ecocity.team_full', ['team' => $lockedTeam->name, 'max' => $maxSize]),
            ]);
        }

        $membership = TeamMembership::create([
            'team_id' => $lockedTeam->id,
            'user_id' => $lockedUser->id,
            'is_captain' => false,
            'joined_at' => now('UTC'),
        ]);

        // Cancel other pending join requests of this user
        TeamJoinRequest::where('user_id', $lockedUser->id)
            ->where('status', TeamApplicationStatus::Pending)
            ->update([
                'status' => TeamApplicationStatus::Cancelled->value,
                'reviewed_at' => now('UTC'),
            ]);

        $newSize = $activeMemberships->count() + 1;
        $this->compositionService->syncOnTeamSizeChange($lockedTeam, $newSize);

        $this->notifications->notifyTeamMembers(
            $lockedTeam,
            'Новый участник в команде',
            "Волонтёр {$lockedUser->name} присоединился к команде «{$lockedTeam->name}».",
            route('teams.show', $lockedTeam),
            $lockedUser->id
        );

        $this->audit->log($actor ?? $lockedUser, 'team.member_joined', $lockedTeam, null, ['user_id' => $lockedUser->id]);

        return $membership;
    }

    public function leaveTeam(Team $team, User $user): void
    {
        DB::transaction(function () use ($team, $user): void {
            // Check active events first so canonical lock order (events -> ... -> teams -> users -> team_memberships) is preserved
            $this->prelockTeamEvents($team->id);

            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $memberships = $lockedTeam->activeMemberships()->orderBy('id')->lockForUpdate()->get();

            $target = $memberships->firstWhere('user_id', $lockedUser->id);
            if (! $target) {
                throw ValidationException::withMessages(['team' => 'Вы не состоите в этой команде.']);
            }

            if ($target->is_captain && $memberships->count() > 1) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.captain_cannot_leave'),
                ]);
            }

            $target->ended_at = now('UTC');
            $target->end_reason = 'left';
            $target->save();

            $remainingCount = $memberships->count() - 1;
            $this->compositionService->syncOnTeamSizeChange($lockedTeam, $remainingCount);

            if ($remainingCount === 0) {
                $lockedTeam->disbanded_at = now('UTC');
                $lockedTeam->disbanded_by = $lockedUser->id;
                $lockedTeam->disband_reason = 'Выход последнего участника';
                $lockedTeam->save();

                TeamJoinRequest::where('team_id', $lockedTeam->id)
                    ->where('status', TeamApplicationStatus::Pending)
                    ->update(['status' => TeamApplicationStatus::Cancelled->value, 'reviewed_at' => now('UTC')]);

                $lockedTeam->invitations()->whereNull('revoked_at')->update(['revoked_at' => now('UTC')]);
                $this->statistics->invalidate();
            } else {
                $this->notifications->notifyTeamMembers(
                    $lockedTeam,
                    'Участник покинул команду',
                    "Участник {$lockedUser->name} покинул команду «{$lockedTeam->name}».",
                    route('teams.show', $lockedTeam)
                );
            }

            $this->audit->log($lockedUser, 'team.member_left', $lockedTeam, null, ['user_id' => $lockedUser->id]);
        }, 3);
    }

    public function removeMember(Team $team, User $captain, User $targetUser): void
    {
        DB::transaction(function () use ($team, $captain, $targetUser): void {
            $this->prelockTeamEvents($team->id);

            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $memberships = $lockedTeam->activeMemberships()->orderBy('id')->lockForUpdate()->get();

            $captainMembership = $memberships->firstWhere('user_id', $captain->id);
            if (! $captainMembership || ! $captainMembership->is_captain) {
                abort(403);
            }

            $target = $memberships->firstWhere('user_id', $targetUser->id);
            if (! $target || $target->is_captain) {
                throw ValidationException::withMessages(['member' => 'Невозможно исключить выбранного участника.']);
            }

            $target->ended_at = now('UTC');
            $target->end_reason = 'removed';
            $target->save();

            $remainingCount = $memberships->count() - 1;
            $this->compositionService->syncOnTeamSizeChange($lockedTeam, $remainingCount);

            $this->notifications->notifyUser(
                $targetUser->id,
                'Вы исключены из команды',
                "Капитан команды «{$lockedTeam->name}» исключил вас из состава.",
                route('teams.index')
            );

            $this->audit->log($captain, 'team.member_removed', $lockedTeam, null, ['removed_user_id' => $targetUser->id]);
        }, 3);
    }

    public function transferCaptaincy(Team $team, User $currentCaptain, User $newCaptain): void
    {
        DB::transaction(function () use ($team, $currentCaptain, $newCaptain): void {
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $memberships = $lockedTeam->activeMemberships()->orderBy('id')->lockForUpdate()->get();

            $oldCap = $memberships->firstWhere('user_id', $currentCaptain->id);
            $newCap = $memberships->firstWhere('user_id', $newCaptain->id);

            if (! $oldCap || ! $oldCap->is_captain || ! $newCap || $oldCap->id === $newCap->id) {
                throw ValidationException::withMessages(['new_captain_id' => 'Выберите действующего участника команды.']);
            }

            $oldCap->is_captain = false;
            $oldCap->save();

            $newCap->is_captain = true;
            $newCap->save();

            $this->notifications->notifyTeamMembers(
                $lockedTeam,
                'Смена капитана команды',
                "Новым капитаном команды «{$lockedTeam->name}» назначен {$newCaptain->name}.",
                route('teams.show', $lockedTeam)
            );

            $this->audit->log(
                $currentCaptain,
                'team.captain_transferred',
                $lockedTeam,
                ['captain_id' => $currentCaptain->id],
                ['captain_id' => $newCaptain->id]
            );
        }, 3);
    }

    public function disbandTeam(Team $team, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($team, $actor, $reason): void {
            $this->prelockTeamEvents($team->id);

            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            if ($lockedTeam->isDisbanded()) {
                return;
            }

            $memberships = $lockedTeam->activeMemberships()->orderBy('id')->lockForUpdate()->get();
            $now = now('UTC');

            foreach ($memberships as $m) {
                $m->ended_at = $now;
                $m->end_reason = 'disbanded';
                $m->save();
            }

            $this->compositionService->syncOnTeamSizeChange($lockedTeam, 0);

            $lockedTeam->disbanded_at = $now;
            $lockedTeam->disbanded_by = $actor->id;
            $lockedTeam->disband_reason = $reason ?: 'Расформирована капитаном';
            $lockedTeam->save();

            TeamJoinRequest::where('team_id', $lockedTeam->id)
                ->where('status', TeamApplicationStatus::Pending)
                ->update(['status' => TeamApplicationStatus::Cancelled->value, 'reviewed_at' => $now]);

            $lockedTeam->invitations()->whereNull('revoked_at')->update(['revoked_at' => $now]);

            foreach ($memberships as $m) {
                if ($m->user_id !== $actor->id) {
                    $this->notifications->notifyUser(
                        $m->user_id,
                        'Команда расформирована',
                        "Команда «{$lockedTeam->name}» была расформирована.",
                        route('teams.index')
                    );
                }
            }

            $this->audit->log($actor, 'team.disbanded', $lockedTeam, null, ['reason' => $lockedTeam->disband_reason]);
            $this->statistics->invalidate();
        }, 3);
    }

    private function prelockTeamEvents(int $teamId): void
    {
        $eventIds = \App\Models\EventRegistration::where('team_id', $teamId)
            ->whereIn('status', ['confirmed', 'waitlist'])
            ->pluck('event_id')
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (! empty($eventIds)) {
            \App\Models\Event::whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get();
        }
    }
}
