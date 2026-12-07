<?php

namespace Tests\Feature\Events;

use App\Enums\EventRegistrationStatus;
use Tests\TestCase;

class EventRegistrationCapacityTest extends TestCase
{
    public function test_registration_is_not_confirmed_when_free_places_insufficient(): void
    {
        $teamOne = $this->createTeamWithMembers(5, 'Команда Пять');
        $teamTwo = $this->createTeamWithMembers(6, 'Команда Шесть');

        $event = $this->createEvent(['max_participants' => 10]);

        $this->actingAs($teamOne['captain'])
            ->post("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamOne['team']->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
            'people_count' => 5,
        ]);

        $response = $this->actingAs($teamTwo['captain'])
            ->post("/events/{$event->id}/registrations");

        $response->assertSessionHasErrors('registration');

        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamTwo['team']->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
        ]);
    }
}
