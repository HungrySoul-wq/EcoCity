<?php

namespace Tests\Feature\Auth;

use App\Enums\EventStatus;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_regular_user_receives_403_on_admin_routes_and_status_change(): void
    {
        $user = $this->createUser();
        $event = $this->createEvent();

        $this->actingAs($user)
            ->get('/events/new')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/users')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/audit')
            ->assertForbidden();

        $this->actingAs($user)
            ->patch("/events/{$event->id}/status", [
                'status' => EventStatus::REGISTRATION_CLOSED->value,
            ])
            ->assertForbidden();
    }

    public function test_logout_get_returns_405(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get('/logout')
            ->assertStatus(405);
    }
}
