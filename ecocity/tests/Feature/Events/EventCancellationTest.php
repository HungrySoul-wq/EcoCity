<?php

namespace Tests\Feature\Events;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Jobs\SendEventCancellationEmails;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EventCancellationTest extends TestCase
{
    public function test_cancelling_event_updates_registrations_and_queues_emails(): void
    {
        Queue::fake();

        $admin = $this->createAdmin();
        $teamData = $this->createTeamWithMembers(3, 'Отменяемая команда');
        $event = $this->createEvent([
            'status' => EventStatus::REGISTRATION_OPEN->value,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($teamData['captain'])
            ->post("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($admin)
            ->patch("/events/{$event->id}/status", [
                'status' => EventStatus::CANCELLED->value,
                'comment' => 'Штормовое предупреждение на весь день',
            ])
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::CANCELLED->value,
        ]);

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamData['team']->id,
            'status' => EventRegistrationStatus::CANCELLED_EVENT->value,
        ]);

        Queue::assertPushed(SendEventCancellationEmails::class, function (SendEventCancellationEmails $job) use ($event) {
            return $job->eventId === $event->id && count($job->recipients) === 3;
        });
    }
}
