<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TeamApplicationStatus;
use App\Http\Requests\Team\RemoveTeamMemberRequest;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Requests\Team\TransferCaptainRequest;
use App\Http\Requests\Team\UpdateTeamRequest;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TeamMembershipService;
use App\Support\TeamNameNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $onlyOpen = (bool) $request->boolean('available');
        $maxSize = (int) config('ecocity.max_team_size', 10);

        $query = Team::with('activeCaptainMembership.user')
            ->withCount('activeMemberships')
            ->whereNull('disbanded_at');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($onlyOpen) {
            $query->having('active_memberships_count', '<', $maxSize);
        }

        $teams = $query->orderBy('name')->paginate(12)->withQueryString();
        $user = $request->user();
        $userTeam = $user?->currentTeam();

        return view('teams.index', compact('teams', 'search', 'onlyOpen', 'maxSize', 'userTeam'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->activeMembership()->exists()) {
            return redirect()->route('teams.show', $user->currentTeam())
                ->withErrors(['team' => __('ecocity.already_in_team', ['team' => $user->currentTeam()->name])]);
        }

        return view('teams.create');
    }

    public function store(StoreTeamRequest $request, TeamMembershipService $membershipService): RedirectResponse
    {
        $team = $membershipService->createTeam(
            $request->user(),
            $request->validated('name'),
            $request->validated('description')
        );

        return redirect()->route('teams.show', $team)->with('success', "Команда «{$team->name}» успешно создана.");
    }

    public function show(Request $request, Team $team): View
    {
        $team->load([
            'activeMemberships.user',
            'activeCaptainMembership.user',
            'creator',
        ]);

        $user = $request->user();
        $isMember = $user && $team->activeMemberships->contains('user_id', $user->id);
        $isCaptain = $user && $user->isCaptainOf($team);

        $pendingRequest = null;
        if ($user && ! $isMember && ! $team->isDisbanded()) {
            $pendingRequest = TeamJoinRequest::where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->where('status', TeamApplicationStatus::Pending)
                ->first();
        }

        $pendingRequestsCount = $isCaptain
            ? $team->pendingJoinRequests()->count()
            : 0;

        $activeRegistrations = EventRegistration::with('event.direction')
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value])
            ->whereHas('event', fn ($q) => $q->whereIn('status', [
                EventStatus::RegistrationOpen->value,
                EventStatus::RegistrationClosed->value,
            ]))
            ->get();

        $completedRegistrations = EventRegistration::with('event.direction')
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->whereHas('event', fn ($q) => $q->where('status', EventStatus::Completed->value))
            ->orderByDesc('id')
            ->get();

        return view('teams.show', compact(
            'team',
            'isMember',
            'isCaptain',
            'pendingRequest',
            'pendingRequestsCount',
            'activeRegistrations',
            'completedRegistrations'
        ));
    }

    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.edit', compact('team'));
    }

    public function update(UpdateTeamRequest $request, Team $team, AuditService $audit): RedirectResponse
    {
        Gate::authorize('update', $team);

        $normalized = TeamNameNormalizer::normalize($request->validated('name'));
        $duplicate = Team::whereNull('disbanded_at')
            ->where('id', '!=', $team->id)
            ->where('active_name_key', $normalized)
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors(['name' => 'Команда с таким названием уже существует.']);
        }

        $old = ['name' => $team->name, 'description' => $team->description];
        $team->name = trim(preg_replace('/\s+/u', ' ', $request->validated('name')) ?? $request->validated('name'));
        $team->description = $request->validated('description');
        $team->save();

        $audit->log($request->user(), 'team.updated', $team, $old, ['name' => $team->name, 'description' => $team->description]);

        return redirect()->route('teams.show', $team)->with('success', 'Информация о команде обновлена.');
    }

    public function disband(Request $request, Team $team, TeamMembershipService $membershipService): RedirectResponse
    {
        Gate::authorize('disband', $team);

        $membershipService->disbandTeam($team, $request->user(), $request->input('disband_reason'));

        return redirect()->route('teams.index')->with('success', "Команда «{$team->name}» расформирована.");
    }

    public function leave(Request $request, Team $team, TeamMembershipService $membershipService): RedirectResponse
    {
        $membershipService->leaveTeam($team, $request->user());

        return redirect()->route('teams.index')->with('success', "Вы покинули команду «{$team->name}».");
    }

    public function removeMember(
        RemoveTeamMemberRequest $request,
        Team $team,
        User $user,
        TeamMembershipService $membershipService
    ): RedirectResponse {
        Gate::authorize('manageMembers', $team);

        $membershipService->removeMember($team, $request->user(), $user);

        return redirect()->route('teams.show', $team)->with('success', "Участник {$user->name} исключён из команды.");
    }

    public function transferCaptain(
        TransferCaptainRequest $request,
        Team $team,
        TeamMembershipService $membershipService
    ): RedirectResponse {
        Gate::authorize('manageMembers', $team);

        $newCaptain = User::findOrFail($request->validated('new_captain_id'));
        $membershipService->transferCaptaincy($team, $request->user(), $newCaptain);

        return redirect()->route('teams.show', $team)->with('success', "Права капитана переданы пользователю {$newCaptain->name}.");
    }
}
