<?php

namespace App\Services;

use App\Enums\TeamApplicationStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamJoinRequestService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function submit(Team $team, User $user, ?string $comment): TeamJoinRequest
    {
        return DB::transaction(function () use ($team, $user, $comment): TeamJoinRequest {
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->isDisbanded()) {
                throw ValidationException::withMessages(['team' => 'Нельзя подать заявку в расформированную команду.']);
            }

            if ($lockedUser->activeMembership()->exists()) {
                $current = $lockedUser->currentTeam();
                throw ValidationException::withMessages([
                    'team' => __('ecocity.already_in_team', ['team' => $current?->name ?? '']),
                ]);
            }

            $maxSize = (int) config('ecocity.max_team_size', 10);
            if ($lockedTeam->activeMemberships()->count() >= $maxSize) {
                throw ValidationException::withMessages([
                    'team' => __('ecocity.team_full', ['team' => $lockedTeam->name, 'max' => $maxSize]),
                ]);
            }

            $existingPending = TeamJoinRequest::where('team_id', $lockedTeam->id)
                ->where('user_id', $lockedUser->id)
                ->where('status', TeamApplicationStatus::Pending)
                ->exists();

            if ($existingPending) {
                throw ValidationException::withMessages([
                    'team' => 'Вы уже подали заявку в эту команду. Дождитесь решения капитана.',
                ]);
            }

            $cooldownHours = (int) config('ecocity.reapply_cooldown_hours', 24);
            $recentRejected = TeamJoinRequest::where('team_id', $lockedTeam->id)
                ->where('user_id', $lockedUser->id)
                ->where('status', TeamApplicationStatus::Rejected)
                ->where('reviewed_at', '>', now('UTC')->subHours($cooldownHours))
                ->orderByDesc('reviewed_at')
                ->first();

            if ($recentRejected) {
                $until = $recentRejected->reviewed_at->copy()->addHours($cooldownHours);
                throw ValidationException::withMessages([
                    'team' => __('ecocity.reapply_cooldown', [
                        'team' => $lockedTeam->name,
                        'datetime' => DateTimeHelper::format($until),
                    ]),
                ]);
            }

            $req = new TeamJoinRequest([
                'team_id' => $lockedTeam->id,
                'user_id' => $lockedUser->id,
                'comment' => $comment,
            ]);
            $req->status = TeamApplicationStatus::Pending;
            $req->save();

            $captainId = $lockedTeam->activeCaptainMembership?->user_id;
            if ($captainId) {
                $this->notifications->notifyUser(
                    $captainId,
                    'Новая заявка на вступление в команду',
                    "Пользователь {$lockedUser->name} подал заявку в команду «{$lockedTeam->name}».",
                    route('teams.join-requests.index', $lockedTeam)
                );
            }

            $this->audit->log($lockedUser, 'team.join_request_submitted', $req);

            return $req;
        }, 3);
    }

    public function review(TeamJoinRequest $joinRequest, User $captain, string $decision): void
    {
        DB::transaction(function () use ($joinRequest, $captain, $decision): void {
            // Prelock events if team participates in events
            $eventIds = \App\Models\EventRegistration::where('team_id', $joinRequest->team_id)
                ->whereIn('status', ['confirmed', 'waitlist'])
                ->pluck('event_id')
                ->unique()
                ->sort()
                ->values()
                ->all();
            if (! empty($eventIds)) {
                \App\Models\Event::whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get();
            }

            $lockedReq = TeamJoinRequest::whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();
            if ($lockedReq->status !== TeamApplicationStatus::Pending) {
                throw ValidationException::withMessages(['request' => 'Заявка уже была рассмотрена.']);
            }

            $team = Team::whereKey($lockedReq->team_id)->lockForUpdate()->firstOrFail();
            $applicant = User::whereKey($lockedReq->user_id)->lockForUpdate()->firstOrFail();

            if ($decision === 'approve') {
                $this->membershipService->addMemberToTeam($team, $applicant, $captain);
                $lockedReq->status = TeamApplicationStatus::Approved;
                $lockedReq->reviewed_by = $captain->id;
                $lockedReq->reviewed_at = now('UTC');
                $lockedReq->save();

                $this->notifications->notifyUser(
                    $applicant->id,
                    'Заявка в команду одобрена',
                    "Ваша заявка на вступление в команду «{$team->name}» одобрена капитаном.",
                    route('teams.show', $team)
                );

                $this->audit->log($captain, 'team.join_request_approved', $lockedReq);
            } else {
                $lockedReq->status = TeamApplicationStatus::Rejected;
                $lockedReq->reviewed_by = $captain->id;
                $lockedReq->reviewed_at = now('UTC');
                $lockedReq->save();

                $this->notifications->notifyUser(
                    $applicant->id,
                    'Заявка в команду отклонена',
                    "Ваша заявка на вступление в команду «{$team->name}» отклонена капитаном.",
                    route('teams.show', $team)
                );

                $this->audit->log($captain, 'team.join_request_rejected', $lockedReq);
            }
        }, 3);
    }

    public function withdraw(Team $team, User $user): void
    {
        $req = TeamJoinRequest::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('status', TeamApplicationStatus::Pending)
            ->firstOrFail();

        $req->status = TeamApplicationStatus::Withdrawn;
        $req->reviewed_at = now('UTC');
        $req->save();

        $this->audit->log($user, 'team.join_request_withdrawn', $req);
    }
}
