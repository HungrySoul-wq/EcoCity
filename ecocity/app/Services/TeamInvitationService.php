<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamInvitationService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $audit,
    ) {}

    /**
     * @return array{invitation: TeamInvitation, plain_token: string}
     */
    public function create(Team $team, User $captain, ?int $maxUses = null, ?int $ttlHours = null): array
    {
        $plainToken = Str::random(40);
        $invitation = TeamInvitation::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $plainToken),
            'max_uses' => $maxUses ?? (int) config('ecocity.invite_max_uses', 5),
            'uses_count' => 0,
            'expires_at' => now('UTC')->addHours($ttlHours ?? (int) config('ecocity.invite_ttl_hours', 72)),
        ]);

        $this->audit->log($captain, 'team.invitation_created', $invitation);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    public function findByPlainToken(string $plainToken): ?TeamInvitation
    {
        $hash = hash('sha256', $plainToken);

        return TeamInvitation::with('team.activeCaptainMembership.user')
            ->where('token_hash', $hash)
            ->first();
    }

    public function accept(string $plainToken, User $user): Team
    {
        return DB::transaction(function () use ($plainToken, $user): Team {
            $hash = hash('sha256', $plainToken);
            $invitation = TeamInvitation::where('token_hash', $hash)->lockForUpdate()->first();

            if (! $invitation) {
                throw ValidationException::withMessages(['invite' => __('ecocity.invalid_invite')]);
            }

            // Prelock events if team participates in events
            $eventIds = \App\Models\EventRegistration::where('team_id', $invitation->team_id)
                ->whereIn('status', ['confirmed', 'waitlist'])
                ->pluck('event_id')
                ->unique()
                ->sort()
                ->values()
                ->all();
            if (! empty($eventIds)) {
                \App\Models\Event::whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get();
            }

            $team = Team::whereKey($invitation->team_id)->lockForUpdate()->firstOrFail();

            if ($invitation->revoked_at !== null || $invitation->expires_at->isPast() || $invitation->uses_count >= $invitation->max_uses || $team->isDisbanded()) {
                throw ValidationException::withMessages(['invite' => __('ecocity.invalid_invite')]);
            }

            $this->membershipService->addMemberToTeam($team, $user, $user);

            $invitation->uses_count += 1;
            $invitation->save();

            $this->audit->log($user, 'team.invitation_accepted', $invitation);

            return $team;
        }, 3);
    }

    public function revoke(TeamInvitation $invitation, User $captain): void
    {
        if ($invitation->revoked_at === null) {
            $invitation->revoked_at = now('UTC');
            $invitation->save();
            $this->audit->log($captain, 'team.invitation_revoked', $invitation);
        }
    }
}
