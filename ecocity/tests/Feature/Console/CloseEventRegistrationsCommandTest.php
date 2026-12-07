<?php

namespace Tests\Feature\Console;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\EventRegistration;
use Tests\TestCase;

class CloseEventRegistrationsCommandTest extends TestCase
{
    public function test_command_closes_expired_registrations_and_is_idempotent(): void
    {
        $teamData = $this->createTeamWithMembers(4, 'Ожидающая команда');

        $event = $this->createEvent([
            'status' => EventStatus::REGISTRATION_OPEN->value,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(3),
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subMinute(),
        ]);

        EventRegistration::query()->create([
            'event_id' => $event->id,
            'team_id' => $teamData['team']->id,
            'status' => EventRegistrationStatus::WAITLIST->value,
            'people_count' => 4,
            'queue_position' => 1,
            'registered_by' => $teamData['captain']->id,
            'waitlisted_at' => now()->subHour(),
        ]);

        $this->artisan('events:close-registrations')
            ->expectsOutputToContain('1')
            ->assertSuccessful();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::REGISTRATION_CLOSED->value,
        ]);

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $teamData['team']->id,
            'status' => EventRegistrationStatus::WAITLIST_EXPIRED->value,
        ]);

        $this->artisan('events:close-registrations')
            ->expectsOutputToContain('0')
            ->assertSuccessful();
    }
}
