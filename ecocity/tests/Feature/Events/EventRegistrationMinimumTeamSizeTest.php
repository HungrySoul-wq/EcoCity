<?php

namespace Tests\Feature\Events;

use Tests\TestCase;

class EventRegistrationMinimumTeamSizeTest extends TestCase
{
    public function test_team_smaller_than_min_team_size_cannot_register(): void
    {
        config(['ecocity.min_team_size' => 4]);

        $smallTeam = $this->createTeamWithMembers(3, 'Маленькая команда');
        $event = $this->createEvent(['max_participants' => 20]);

        $response = $this->actingAs($smallTeam['captain'])
            ->post("/events/{$event->id}/registrations");

        $response->assertSessionHasErrors('team');

        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $smallTeam['team']->id,
        ]);
    }
}
