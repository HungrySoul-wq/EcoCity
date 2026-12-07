<?php

namespace Tests\Feature\Events;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\EventRegistration;
use Tests\TestCase;

class TeamMembershipRegistrationTest extends TestCase
{
    public function test_member_cannot_leave_team_registered_for_closed_event(): void
    {
        $teamData = $this->createTeamWithMembers(3, 'Закрытая регистрация');
        $member = $teamData['members'][1];

        $event = $this->createEvent([
            'status' => EventStatus::REGISTRATION_CLOSED->value,
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subHour(),
        ]);

        EventRegistration::query()->create([
            'event_id' => $event->id,
            'team_id' => $teamData['team']->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
            'people_count' => 3,
            'registered_by' => $teamData['captain']->id,
            'confirmed_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($member)
            ->delete("/teams/{$teamData['team']->id}/leave");

        $response->assertSessionHasErrors('team');

        $this->assertDatabaseHas('team_memberships', [
            'team_id' => $teamData['team']->id,
            'user_id' => $member->id,
            'ended_at' => null,
        ]);
    }
}
