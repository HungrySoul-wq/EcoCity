<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\StoreTeamInvitationRequest;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Services\TeamInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamInvitationController extends Controller
{
    public function index(Team $team): View
    {
        Gate::authorize('manageMembers', $team);

        $invitations = $team->invitations()
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();

        return view('teams.invitations', compact('team', 'invitations'));
    }

    public function store(StoreTeamInvitationRequest $request, Team $team, TeamInvitationService $service): RedirectResponse
    {
        Gate::authorize('manageMembers', $team);

        $result = $service->create(
            $team,
            $request->user(),
            $request->validated('max_uses'),
            $request->validated('ttl_hours')
        );

        $inviteUrl = route('invites.show', $result['plain_token']);

        return redirect()->route('teams.invitations.index', $team)
            ->with('success', 'Ссылка-приглашение создана. Скопируйте её сейчас — в открытом виде она показывается только один раз.')
            ->with('generated_invite_url', $inviteUrl);
    }

    public function destroy(Request $request, Team $team, TeamInvitation $invitation, TeamInvitationService $service): RedirectResponse
    {
        Gate::authorize('manageMembers', $team);

        if ($invitation->team_id !== $team->id) {
            abort(404);
        }

        $service->revoke($invitation, $request->user());

        return redirect()->route('teams.invitations.index', $team)->with('success', 'Приглашение отозвано.');
    }

    public function showPublic(Request $request, string $token, TeamInvitationService $service): View
    {
        $invitation = $service->findByPlainToken($token);
        $isValid = $invitation !== null && $invitation->isValid();

        if (! $isValid && $request->user() === null) {
            // Guests see clear expired/invalid page without leaking details
        }

        $user = $request->user();
        $userTeam = $user?->currentTeam();

        return view('invites.show', compact('invitation', 'token', 'isValid', 'user', 'userTeam'));
    }

    public function accept(Request $request, string $token, TeamInvitationService $service): RedirectResponse
    {
        $team = $service->accept($token, $request->user());

        return redirect()->route('teams.show', $team)
            ->with('success', "Вы успешно вступили в команду «{$team->name}» по приглашению!");
    }
}
