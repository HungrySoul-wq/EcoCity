<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Tests\TestCase;

class EventLifecycleAndRegistrationTest extends TestCase
{
    private function makeTeamWithMembers(string $name, int $count, int $seedOffset): array
    {
        $users = [];
        for ($i = 0; $i < $count; $i++) {
            $idx = $seedOffset + $i;
            $users[] = User::factory()->create(['phone' => '+7705' . str_pad((string) $idx, 7, '0', STR_PAD_LEFT)]);
        }
        $team = Team::create(['name' => $name, 'created_by' => $users[0]->id]);
        foreach ($users as $i => $u) {
            TeamMembership::create([
                'team_id' => $team->id,
                'user_id' => $u->id,
                'is_captain' => $i === 0,
                'joined_at' => now('UTC'),
            ]);
        }

        return [$team, $users];
    }

    public function test_event_registration_waitlist_fifo_promotion_time_conflict_and_attendance(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'phone' => '+77010009999']);
        $dir = Direction::first();

        [$teamA, $usersA] = $this->makeTeamWithMembers('Команда Альфа', 3, 100);
        [$teamB, $usersB] = $this->makeTeamWithMembers('Команда Бета', 3, 200);
        [$teamC, $usersC] = $this->makeTeamWithMembers('Команда Гамма', 2, 300);

        $event = new Event([
            'direction_id' => $dir->id,
            'title' => 'Очистка парка А',
            'description' => 'Подробное описание экологической акции.',
            'starts_at' => now('UTC')->addDays(5),
            'ends_at' => now('UTC')->addDays(5)->addHours(3),
            'registration_starts_at' => now('UTC')->subHour(),
            'registration_ends_at' => now('UTC')->addDays(4),
            'location' => 'Центральный парк',
            'max_participants' => 5,
            'created_by' => $admin->id,
        ]);
        $event->status = EventStatus::RegistrationOpen;
        $event->save();

        // Team A (3) registers -> confirmed (3/5 occupied)
        $this->actingAs($usersA[0])
            ->post("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");
        $this->assertDatabaseHas('event_registrations', ['team_id' => $teamA->id, 'status' => 'confirmed']);

        // Team B (3) does not fit (2 free) -> joins waitlist #1
        $this->actingAs($usersB[0])
            ->post("/events/{$event->id}/registrations", ['join_waitlist' => '1'])
            ->assertRedirect("/events/{$event->id}");
        $this->assertDatabaseHas('event_registrations', ['team_id' => $teamB->id, 'status' => 'waitlist', 'queue_position' => 1]);

        // Team C (2) -> joins waitlist #2 (even though 2 seats exist, FIFO queue has Team B ahead)
        $this->actingAs($usersC[0])
            ->post("/events/{$event->id}/registrations", ['join_waitlist' => '1'])
            ->assertRedirect("/events/{$event->id}");

        // Time conflict check on overlapping event
        $overlappingEvent = new Event([
            'direction_id' => $dir->id,
            'title' => 'Пересекающаяся акция',
            'description' => 'Описание пересекающейся акции.',
            'starts_at' => now('UTC')->addDays(5)->addHour(),
            'ends_at' => now('UTC')->addDays(5)->addHours(4),
            'registration_starts_at' => now('UTC')->subHour(),
            'registration_ends_at' => now('UTC')->addDays(4),
            'location' => 'Набережная',
            'max_participants' => 20,
            'created_by' => $admin->id,
        ]);
        $overlappingEvent->status = EventStatus::RegistrationOpen;
        $overlappingEvent->save();

        $this->actingAs($usersA[0])
            ->post("/events/{$overlappingEvent->id}/registrations")
            ->assertSessionHasErrors('registration');

        // Team A cancels -> 5 seats free -> both Team B (3) and Team C (2) are promoted from waitlist!
        $this->actingAs($usersA[0])
            ->delete("/events/{$event->id}/registrations")
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('event_registrations', ['team_id' => $teamB->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('event_registrations', ['team_id' => $teamC->id, 'status' => 'confirmed']);

        // Admin transitions event to RegistrationClosed -> Completed and marks attendance
        $this->actingAs($admin)
            ->patch("/events/{$event->id}/status", ['status' => EventStatus::RegistrationClosed->value])
            ->assertRedirect("/events/{$event->id}");

        $this->actingAs($admin)
            ->patch("/events/{$event->id}/status", ['status' => EventStatus::Completed->value])
            ->assertRedirect("/events/{$event->id}");

        $memberSnap = $event->confirmedRegistrations()->first()->members()->first();
        $this->actingAs($admin)
            ->put("/events/{$event->id}/attendance", ['attended' => [$memberSnap->id]])
            ->assertRedirect("/events/{$event->id}");

        $this->assertDatabaseHas('event_attendances', [
            'event_registration_member_id' => $memberSnap->id,
            'attended' => true,
        ]);
    }
}
