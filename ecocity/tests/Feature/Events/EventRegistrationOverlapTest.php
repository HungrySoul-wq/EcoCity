<?php

namespace Tests\Feature\Events;

use App\Enums\EventRegistrationStatus;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EventRegistrationOverlapTest extends TestCase
{
    public function test_team_cannot_register_for_overlapping_events(): void
    {
        $teamData = $this->createTeamWithMembers(4, 'Зелёный вектор');
        $start = Carbon::now('UTC')->addDays(7)->setTime(10, 0);

        $event1 = $this->createEvent([
            'name' => 'Утренний субботник',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(4),
        ]);

        $event2 = $this->createEvent([
            'name' => 'Пересекающаяся акция',
            'starts_at' => $start->copy()->addHours(2),
            'ends_at' => $start->copy()->addHours(6),
        ]);

        $this->actingAs($teamData['captain'])
            ->post("/events/{$event1->id}/registrations")
            ->assertRedirect("/events/{$event1->id}");

        $response = $this->actingAs($teamData['captain'])
            ->post("/events/{$event2->id}/registrations");

        $response->assertSessionHasErrors('registration');

        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event2->id,
            'team_id' => $teamData['team']->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
        ]);
    }
}
