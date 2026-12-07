<?php

namespace Tests\Feature\Events;

use App\Enums\EventRegistrationStatus;
use Tests\TestCase;

class WaitlistPromotionTest extends TestCase
{
    public function test_cancelling_registration_promotes_eligible_waitlist_teams_and_preserves_ineligible_positions(): void
    {
        $teamConfirmed = $this->createTeamWithMembers(6, 'Команда Основная');
        $teamTooLarge = $this->createTeamWithMembers(9, 'Команда Большая');
        $teamEligible = $this->createTeamWithMembers(5, 'Команда Подходящая');

        $event = $this->createEvent(['max_participants' => 8]);

        $this->actingAs($teamConfirmed['captain'])
            ->post("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($teamTooLarge['captain'])
            ->post("/events/{$event->id}/registrations", ['join_waitlist' => 1])
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($teamEligible['captain'])
            ->post("/events/{$event->id}/registrations", ['join_waitlist' => 1])
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($teamConfirmed['captain'])
            ->delete("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamConfirmed['team']->id,
            'status' => EventRegistrationStatus::CANCELLED_BY_TEAM->value,
        ]);

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamEligible['team']->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
        ]);

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamTooLarge['team']->id,
            'status' => EventRegistrationStatus::WAITLIST->value,
            'queue_position' => 1,
        ]);
    }
}
