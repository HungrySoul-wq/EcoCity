<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Tests\TestCase;

class TeamAndInvitationTest extends TestCase
{
    public function test_team_creation_uniqueness_join_request_cooldown_and_invitations(): void
    {
        $captain = User::factory()->create(['phone' => '+77011110001']);
        $member2 = User::factory()->create(['phone' => '+77011110002']);
        $member3 = User::factory()->create(['phone' => '+77011110003']);

        // Create team
        $this->actingAs($captain)
            ->post('/teams', ['name' => 'Зелёный Вектор', 'description' => 'Тест'])
            ->assertRedirect();

        $team = Team::where('name', 'Зелёный Вектор')->firstOrFail();

        // Duplicate name (case/space insensitive) blocked
        $this->actingAs($member2)
            ->post('/teams', ['name' => '  зелёный   вектор '])
            ->assertSessionHasErrors('name');

        // Member2 submits join request -> Captain rejects -> Cooldown blocks immediate reapply
        $this->actingAs($member2)
            ->post("/teams/{$team->id}/join-requests", ['comment' => 'Хочу к вам'])
            ->assertRedirect("/teams/{$team->id}");

        $joinReq = $team->joinRequests()->firstOrFail();
        $this->actingAs($captain)
            ->patch("/teams/{$team->id}/join-requests/{$joinReq->id}", ['decision' => 'reject'])
            ->assertRedirect("/teams/{$team->id}/join-requests");

        $this->actingAs($member2)
            ->post("/teams/{$team->id}/join-requests", ['comment' => 'Повтор'])
            ->assertSessionHasErrors('team');

        // Captain creates invitation link and Member3 joins via token
        $inviteResp = $this->actingAs($captain)
            ->post("/teams/{$team->id}/invitations", ['max_uses' => 2, 'ttl_hours' => 24]);
        $inviteUrl = $inviteResp->getSession()->get('generated_invite_url');
        $this->assertNotEmpty($inviteUrl);

        $token = basename(parse_url($inviteUrl, PHP_URL_PATH));
        $this->actingAs($member3)
            ->post("/invite/{$token}/accept")
            ->assertRedirect("/teams/{$team->id}");

        $this->assertEquals(2, $team->activeMemberships()->count());

        // Captain cannot leave while others remain, must transfer captaincy first
        $this->actingAs($captain)
            ->delete("/teams/{$team->id}/leave")
            ->assertSessionHasErrors('team');

        $this->actingAs($captain)
            ->patch("/teams/{$team->id}/captain", ['new_captain_id' => $member3->id])
            ->assertRedirect("/teams/{$team->id}");

        $this->actingAs($captain)
            ->delete("/teams/{$team->id}/leave")
            ->assertRedirect('/teams');

        // Last member leaves -> team auto-disbands
        $this->actingAs($member3)
            ->delete("/teams/{$team->id}/leave")
            ->assertRedirect('/teams');

        $this->assertNotNull($team->fresh()->disbanded_at);
    }
}
