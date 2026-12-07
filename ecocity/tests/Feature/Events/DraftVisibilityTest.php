<?php

namespace Tests\Feature\Events;

use App\Enums\EventStatus;
use Tests\TestCase;

class DraftVisibilityTest extends TestCase
{
    public function test_user_and_guest_receive_404_when_opening_draft_event(): void
    {
        $draft = $this->createEvent(['status' => EventStatus::DRAFT->value]);
        $user = $this->createUser();
        $admin = $this->createAdmin();

        $this->get("/events/{$draft->id}")->assertNotFound();
        $this->actingAs($user)->get("/events/{$draft->id}")->assertNotFound();
        $this->actingAs($admin)->get("/events/{$draft->id}")->assertOk();
    }
}
