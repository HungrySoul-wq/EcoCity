<?php

namespace Tests\Feature\Teams;

use App\Models\TeamInvitation;
use App\Models\User;
use Tests\TestCase;

class TeamInvitationTest extends TestCase
{
    public function test_expired_and_exhausted_invitations_return_404(): void
    {
        $teamData = $this->createTeamWithMembers(2, 'Пригласители');
        $user = $this->createUser();

        $expiredToken = str_repeat('E', 42);
        TeamInvitation::query()->create([
            'team_id' => $teamData['team']->id,
            'created_by' => $teamData['captain']->id,
            'token_hash' => hash('sha256', $expiredToken),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => now()->subHour(),
        ]);

        $exhaustedToken = str_repeat('X', 42);
        TeamInvitation::query()->create([
            'team_id' => $teamData['team']->id,
            'created_by' => $teamData['captain']->id,
            'token_hash' => hash('sha256', $exhaustedToken),
            'max_uses' => 2,
            'uses_count' => 2,
            'expires_at' => now()->addDays(5),
        ]);

        $this->actingAs($user)->get("/invite/{$expiredToken}")->assertNotFound();
        $this->actingAs($user)->get("/invite/{$exhaustedToken}")->assertNotFound();
    }

    public function test_guest_registering_via_invitation_is_redirected_back_and_can_join(): void
    {
        $teamData = $this->createTeamWithMembers(2, 'Команда Мечты');

        $token = str_repeat('A', 42);
        TeamInvitation::query()->create([
            'team_id' => $teamData['team']->id,
            'created_by' => $teamData['captain']->id,
            'token_hash' => hash('sha256', $token),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => now()->addDays(5),
        ]);

        $this->get("/invite/{$token}")->assertOk();

        $registerResponse = $this->post('/register', [
            'name' => 'Динара Серикова',
            'email' => 'dinara@ecocity.wsk',
            'phone' => '+7 (701) 555-44-33',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $registerResponse->assertRedirect(route('invitations.show', ['token' => $token]));

        $this->post("/invite/{$token}/accept")
            ->assertRedirect("/teams/{$teamData['team']->id}");

        $user = User::query()->where('email', 'dinara@ecocity.wsk')->firstOrFail();

        $this->assertDatabaseHas('team_memberships', [
            'team_id' => $teamData['team']->id,
            'user_id' => $user->id,
            'ended_at' => null,
        ]);
    }
}
