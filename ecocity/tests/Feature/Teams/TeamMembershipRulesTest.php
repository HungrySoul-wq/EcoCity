<?php

namespace Tests\Feature\Teams;

use Tests\TestCase;

class TeamMembershipRulesTest extends TestCase
{
    public function test_captain_cannot_leave_team_with_other_members(): void
    {
        $teamData = $this->createTeamWithMembers(3, 'Команда с участниками');

        $response = $this->actingAs($teamData['captain'])
            ->delete("/teams/{$teamData['team']->id}/leave");

        $response->assertSessionHasErrors('membership');

        $this->assertDatabaseHas('teams', [
            'id' => $teamData['team']->id,
            'disbanded_at' => null,
        ]);
    }

    public function test_solo_captain_leaving_disbands_team(): void
    {
        $solo = $this->createTeamWithMembers(1, 'Соло команда');

        $this->actingAs($solo['captain'])
            ->delete("/teams/{$solo['team']->id}/leave")
            ->assertRedirect('/teams');

        $team = $solo['team']->fresh();
        $this->assertNotNull($team->disbanded_at);
    }
}
