<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\EcoEvent;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcoCityCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_volunteer_can_register_and_capacity_limit_is_enforced(): void
    {
        $organizer = User::create([
            'name' => 'Org',
            'email' => 'org@ecocity.kz',
            'password' => 'secret123',
            'role' => 'organizer',
        ]);

        $event = EcoEvent::create([
            'organizer_id' => $organizer->id,
            'title' => 'Mini Cleanup',
            'slug' => 'mini-cleanup',
            'category' => 'cleanup',
            'location' => 'Park',
            'description' => 'Test cleanup event description',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'max_participants' => 1,
            'eco_points_reward' => 80,
            'status' => 'published',
        ]);

        $vol1 = User::create([
            'name' => 'Vol 1',
            'email' => 'v1@ecocity.kz',
            'password' => 'secret123',
            'role' => 'volunteer',
        ]);

        $vol2 = User::create([
            'name' => 'Vol 2',
            'email' => 'v2@ecocity.kz',
            'password' => 'secret123',
            'role' => 'volunteer',
        ]);

        // First volunteer registers successfully
        $this->actingAs($vol1)
            ->post(route('events.register', $event))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('user_notifications', ['user_id' => $vol1->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'event.registered', 'user_id' => $vol1->id]);

        // Second volunteer is blocked because max_participants = 1
        $this->actingAs($vol2)
            ->post(route('events.register', $event))
            ->assertSessionHasErrors('registration');

        // Organizer completes event and awards eco-points
        $this->actingAs($organizer)
            ->post(route('events.complete', $event), [
                'attended_user_ids' => [$vol1->id],
            ])
            ->assertSessionHas('success');

        $this->assertEquals(80, $vol1->fresh()->eco_points);
    }

    public function test_volunteer_cannot_create_events_or_access_admin_reports(): void
    {
        $volunteer = User::create([
            'name' => 'Vol',
            'email' => 'v@ecocity.kz',
            'password' => 'secret123',
            'role' => 'volunteer',
        ]);

        $this->actingAs($volunteer)
            ->get(route('events.create'))
            ->assertStatus(403);

        $this->actingAs($volunteer)
            ->get(route('admin.reports'))
            ->assertStatus(403);
    }
}
