<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use App\Support\DateTimeHelper;
use Tests\TestCase;

class EventOptimisticLockTest extends TestCase
{
    public function test_stale_version_does_not_overwrite_newer_event_changes(): void
    {
        $admin = $this->createAdmin();
        $event = $this->createEvent([
            'name' => 'Исходное название',
            'status' => EventStatus::DRAFT->value,
            'version' => 1,
            'created_by' => $admin->id,
        ]);

        $payload = [
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => DateTimeHelper::toInputValue($event->starts_at),
            'ends_at' => DateTimeHelper::toInputValue($event->ends_at),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => DateTimeHelper::toInputValue($event->registration_starts_at),
            'registration_ends_at' => DateTimeHelper::toInputValue($event->registration_ends_at),
        ];

        $this->actingAs($admin)
            ->put("/events/{$event->id}", [
                ...$payload,
                'version' => 1,
                'name' => 'Обновлённое первым админом',
            ])
            ->assertRedirect("/events/{$event->id}");

        $secondResponse = $this->actingAs($admin)
            ->put("/events/{$event->id}", [
                ...$payload,
                'version' => 1,
                'name' => 'Перезаписанное вторым админом',
            ]);

        $secondResponse->assertSessionHasErrors('version');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'name' => 'Обновлённое первым админом',
            'version' => 2,
        ]);
    }
}
