<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TeamInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TeamInvitationPageController extends Controller
{
    public function __construct(
        private readonly TeamInvitationService $invitationService
    ) {}

    public function show(string $token): View
    {
        $user = Auth::user();

        abort_if($user instanceof User && $user->isAdmin(), 403);

        $invitation = $this->invitationService->findUsableOrFail($token);
        $team = $invitation->team;
        $team->loadMissing(['activeCaptain.user'])->loadCount('activeMemberships');

        if ($user === null) {
            session()->put('url.intended', route('invitations.show', ['token' => $token]));
        }

        return view('teams.invite', [
            'team' => $team,
            'invitation' => $invitation,
            'token' => $token,
            'userActiveMembership' => $user?->activeMembership()->with('team')->first(),
        ]);
    }

    public function accept(string $token): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_if($user === null, 401);
        abort_if($user->isAdmin(), 403);

        $membership = $this->invitationService->accept(
            token: $token,
            user: $user,
        );

        return redirect()
            ->route('teams.show', $membership->team_id)
            ->with('success', 'Вы вступили в команду.');
    }
}
