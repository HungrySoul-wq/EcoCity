<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\ReviewTeamJoinRequest;
use App\Http\Requests\Team\StoreTeamJoinRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamJoinRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamJoinRequestController extends Controller
{
    public function index(Team $team): View
    {
        Gate::authorize('manageMembers', $team);

        $requests = $team->joinRequests()
            ->with(['user', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('teams.join-requests', compact('team', 'requests'));
    }

    public function store(StoreTeamJoinRequest $request, Team $team, TeamJoinRequestService $service): RedirectResponse
    {
        $service->submit($team, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $team)->with('success', 'Заявка на вступление отправлена капитану команды.');
    }

    public function destroy(Request $request, Team $team, TeamJoinRequestService $service): RedirectResponse
    {
        $service->withdraw($team, $request->user());

        return redirect()->route('teams.show', $team)->with('success', 'Ваша заявка на вступление отозвана.');
    }

    public function review(
        ReviewTeamJoinRequest $request,
        Team $team,
        TeamJoinRequest $joinRequest,
        TeamJoinRequestService $service
    ): RedirectResponse {
        Gate::authorize('manageMembers', $team);

        if ($joinRequest->team_id !== $team->id) {
            abort(404);
        }

        $service->review($joinRequest, $request->user(), $request->validated('decision'));

        $msg = $request->validated('decision') === 'approve'
            ? 'Заявка одобрена, участник добавлен в команду.'
            : 'Заявка отклонена.';

        return redirect()->route('teams.join-requests.index', $team)->with('success', $msg);
    }
}
