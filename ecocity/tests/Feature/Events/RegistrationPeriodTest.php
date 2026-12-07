<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use Tests\TestCase;

class RegistrationPeriodTest extends TestCase
{
    public function test_registration_after_period_end_is_rejected_even_when_status_is_open(): void
    {
        $teamData = $this->createTeamWithMembers(4, 'Команда Период');

        $event = $this->createEvent([
            'status' => EventStatus::REGISTRATION_OPEN->value,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(3),
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($teamData['captain'])
            ->post("/events/{$event->id}/registrations");

        $response->assertSessionHasErrors('registration');

        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamData['team']->id,
        ]);
    }
}
