<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use Tests\TestCase;

class EventCompletionTest extends TestCase
{
    public function test_transition_to_completed_before_event_end_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $event = $this->createEvent([
            'status' => EventStatus::REGISTRATION_CLOSED->value,
            'starts_at' => now()->addHours(2),
            'ends_at' => now()->addHours(5),
            'registration_starts_at' => now()->subDays(2),
            'registration_ends_at' => now()->subHour(),
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->patch("/events/{$event->id}/status", [
                'status' => EventStatus::COMPLETED->value,
            ]);

        $response->assertSessionHasErrors('status');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::REGISTRATION_CLOSED->value,
        ]);
    }
}
