<?php

namespace Tests\Feature\Teams;

use App\Enums\TeamJoinRequestStatus;
use App\Models\TeamJoinRequest;
use Tests\TestCase;

class TeamJoinRequestTest extends TestCase
{
    public function test_approving_join_request_exceeding_event_limit_is_rolled_back(): void
    {
        $teamData = $this->createTeamWithMembers(5, 'Команда Лимит');
        $event = $this->createEvent(['max_participants' => 5]);

        $this->actingAs($teamData['captain'])
            ->post("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $candidate = $this->createUser();

        $this->actingAs($candidate)
            ->post("/teams/{$teamData['team']->id}/join-requests", [
                'message' => 'Хочу вступить',
            ])
            ->assertRedirect("/teams/{$teamData['team']->id}");

        $joinRequest = TeamJoinRequest::query()
            ->where('team_id', $teamData['team']->id)
            ->where('user_id', $candidate->id)
            ->firstOrFail();

        $response = $this->actingAs($teamData['captain'])
            ->patch("/teams/{$teamData['team']->id}/join-requests/{$joinRequest->id}", [
                'decision' => 'approve',
            ]);

        $response->assertSessionHasErrors('team');

        $this->assertDatabaseHas('team_join_requests', [
            'id' => $joinRequest->id,
            'status' => TeamJoinRequestStatus::PENDING->value,
        ]);

        $this->assertDatabaseMissing('team_memberships', [
            'team_id' => $teamData['team']->id,
            'user_id' => $candidate->id,
        ]);
    }

    public function test_joining_one_team_annuls_all_other_pending_requests(): void
    {
        $teamOne = $this->createTeamWithMembers(3, 'Первая команда');
        $teamTwo = $this->createTeamWithMembers(3, 'Вторая команда');
        $candidate = $this->createUser();

        $this->actingAs($candidate)
            ->post("/teams/{$teamOne['team']->id}/join-requests")
            ->assertRedirect("/teams/{$teamOne['team']->id}");

        $this->actingAs($candidate)
            ->post("/teams/{$teamTwo['team']->id}/join-requests")
            ->assertRedirect("/teams/{$teamTwo['team']->id}");

        $reqOne = TeamJoinRequest::query()
            ->where('team_id', $teamOne['team']->id)
            ->where('user_id', $candidate->id)
            ->firstOrFail();

        $reqTwo = TeamJoinRequest::query()
            ->where('team_id', $teamTwo['team']->id)
            ->where('user_id', $candidate->id)
            ->firstOrFail();

        $this->actingAs($teamOne['captain'])
            ->patch("/teams/{$teamOne['team']->id}/join-requests/{$reqOne->id}", [
                'decision' => 'approve',
            ])
            ->assertRedirect("/teams/{$teamOne['team']->id}/join-requests");

        $this->assertDatabaseHas('team_join_requests', [
            'id' => $reqOne->id,
            'status' => TeamJoinRequestStatus::APPROVED->value,
        ]);

        $this->assertDatabaseHas('team_join_requests', [
            'id' => $reqTwo->id,
            'status' => TeamJoinRequestStatus::ANNULLED->value,
        ]);
    }
}
