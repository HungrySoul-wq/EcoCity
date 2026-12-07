<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventStatusTransitionsTest extends TestCase
{
    #[DataProvider('invalidTransitionsProvider')]
    public function test_invalid_status_transition_is_rejected(string $from, string $to): void
    {
        $admin = $this->createAdmin();
        $event = $this->createEvent([
            'status' => $from,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->patch("/events/{$event->id}/status", [
                'status' => $to,
                'comment' => 'Тестовая смена статуса с комментарием более десяти символов',
            ]);

        $response->assertSessionHasErrors('status');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => $from,
        ]);
    }

    public static function invalidTransitionsProvider(): array
    {
        return [
            'draft -> closed' => [EventStatus::DRAFT->value, EventStatus::REGISTRATION_CLOSED->value],
            'draft -> completed' => [EventStatus::DRAFT->value, EventStatus::COMPLETED->value],
            'open -> completed' => [EventStatus::REGISTRATION_OPEN->value, EventStatus::COMPLETED->value],
            'closed -> draft' => [EventStatus::REGISTRATION_CLOSED->value, EventStatus::DRAFT->value],
            'completed -> draft' => [EventStatus::COMPLETED->value, EventStatus::DRAFT->value],
            'completed -> open' => [EventStatus::COMPLETED->value, EventStatus::REGISTRATION_OPEN->value],
            'completed -> closed' => [EventStatus::COMPLETED->value, EventStatus::REGISTRATION_CLOSED->value],
            'completed -> cancelled' => [EventStatus::COMPLETED->value, EventStatus::CANCELLED->value],
            'cancelled -> draft' => [EventStatus::CANCELLED->value, EventStatus::DRAFT->value],
            'cancelled -> open' => [EventStatus::CANCELLED->value, EventStatus::REGISTRATION_OPEN->value],
            'cancelled -> closed' => [EventStatus::CANCELLED->value, EventStatus::REGISTRATION_CLOSED->value],
            'cancelled -> completed' => [EventStatus::CANCELLED->value, EventStatus::COMPLETED->value],
        ];
    }
}
