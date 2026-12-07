<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\RemoveTeamMemberRequest;
use App\Http\Requests\Team\TransferCaptainRequest;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TeamMembershipController extends Controller
{
    public function __construct(
        private readonly TeamMembershipService $membershipService
    ) {}

    public function leave(Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        /** @var User $user */
        $user = Auth::user();

        $membership = TeamMembership::query()
            ->where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->firstOrFail();

        $this->membershipService->leave(
            membership: $membership,
            user: $user,
        );

        return redirect()
            ->route('teams.index')
            ->with('success', 'Вы покинули команду.');
    }

    public function remove(
        RemoveTeamMemberRequest $request,
        Team $team,
        User $user
    ): RedirectResponse {
        Gate::authorize('removeMember', $team);

        $membership = TeamMembership::query()
            ->where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->firstOrFail();

        /** @var User $actor */
        $actor = Auth::user();
        $data = $request->validated();
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            $reason = $actor->isAdmin()
                ? 'Исключён администратором'
                : 'Исключён капитаном';
        }

        $this->membershipService->exclude(
            membership: $membership,
            actor: $actor,
            reason: $reason,
            isAdministrator: $actor->isAdmin(),
        );

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Участник исключён из команды.');
    }

    public function transferCaptain(
        TransferCaptainRequest $request,
        Team $team
    ): RedirectResponse {
        Gate::authorize('manageMembers', $team);

        /** @var User $user */
        $user = Auth::user();

        $data = $request->validated();

        $newCaptain = User::query()
            ->findOrFail((int) $data['user_id']);

        $this->membershipService->transferCaptain(
            team: $team,
            currentCaptain: $user,
            newCaptain: $newCaptain,
            currentPassword: $data['current_password'],
        );

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Капитан команды изменён.');
    }
}
