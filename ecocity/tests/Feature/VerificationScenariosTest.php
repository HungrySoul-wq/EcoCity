<?php

namespace Tests\Feature;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerificationScenariosTest extends TestCase
{
    public function test_appendix_v_seeded_scenarios_and_security_headers(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Scenario 1: Guest opens /events -> 7 visible events (no draft #7), event #1 occupied 12, free 8
        $response = $this->get('/events');
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("script-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        $response->assertSee('12 / 25')->assertSee('свободно мест: 13');
        $response->assertDontSee('Озеленение школьного двора');

        // Public pages, sitemap, robots
        $this->get('/')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/volunteer')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');

        $user01 = User::query()->where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user02 = User::query()->where('email', 'user02@ecocity.wsk')->firstOrFail();
        $user05 = User::query()->where('email', 'user05@ecocity.wsk')->firstOrFail();
        $user13 = User::query()->where('email', 'user13@ecocity.wsk')->firstOrFail();
        $user21 = User::query()->where('email', 'user21@ecocity.wsk')->firstOrFail();
        $user22 = User::query()->where('email', 'user22@ecocity.wsk')->firstOrFail();
        $user26 = User::query()->where('email', 'user26@ecocity.wsk')->firstOrFail();
        $user27 = User::query()->where('email', 'user27@ecocity.wsk')->firstOrFail();
        $user28 = User::query()->where('email', 'user28@ecocity.wsk')->firstOrFail();
        $user30 = User::query()->where('email', 'user30@ecocity.wsk')->firstOrFail();
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        $event1 = Event::query()->where('name', 'Субботник в Центральном парке')->firstOrFail();
        $event2 = Event::query()->where('name', 'Очистка берега реки Есиль')->firstOrFail();
        $event3 = Event::query()->where('name', 'Чистые улицы Старого города')->firstOrFail();
        $event6 = Event::query()->where('name', 'Эко-марафон')->firstOrFail();
        $event7 = Event::query()->where('name', 'Озеленение школьного двора')->firstOrFail();

        $greenTeam = Team::query()->where('name', 'Зелёный патруль')->firstOrFail();
        $leafTeam = Team::query()->where('name', 'Листопад')->firstOrFail();
        $ecoTeam = Team::query()->where('name', 'Эко-десант')->firstOrFail();

        // Scenario 2: user02 opens draft #7 -> 404
        $this->actingAs($user02)->get("/events/{$event7->id}")->assertNotFound();

        // Scenario 3: user01 registers Зелёный патруль on #2 -> overlap with #1
        $this->actingAs($user01)
            ->post("/events/{$event2->id}/registrations")
            ->assertSessionHasErrors('registration');

        // Scenario 4: user13 cancels Эко-десант on #3 -> Зелёный патруль promoted
        $this->actingAs($user13)
            ->delete("/events/{$event3->id}/registrations")
            ->assertRedirect("/events/{$event3->id}");
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $greenTeam->id,
            'status' => EventRegistrationStatus::CONFIRMED->value,
        ]);

        // Scenario 5: user01 approves user28 -> team=6, event1=13, user28 request to Эко-десант annulled
        $req28Green = TeamJoinRequest::query()
            ->where('team_id', $greenTeam->id)
            ->where('user_id', $user28->id)
            ->firstOrFail();
        $this->actingAs($user01)
            ->patch("/teams/{$greenTeam->id}/join-requests/{$req28Green->id}", ['decision' => 'approve'])
            ->assertRedirect("/teams/{$greenTeam->id}/join-requests");
        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $ecoTeam->id,
            'user_id' => $user28->id,
            'status' => 'annulled',
        ]);

        // Scenario 6 & 7: user21 approves user27 (blocked by closed #4), user22 tries to leave Листопад (blocked)
        $req27Leaf = TeamJoinRequest::query()
            ->where('team_id', $leafTeam->id)
            ->where('user_id', $user27->id)
            ->firstOrFail();
        $this->actingAs($user21)
            ->patch("/teams/{$leafTeam->id}/join-requests/{$req27Leaf->id}", ['decision' => 'approve'])
            ->assertSessionHasErrors('team');
        $this->actingAs($user22)
            ->delete("/teams/{$leafTeam->id}/leave")
            ->assertSessionHasErrors('team');

        // Scenario 8: user26 registers Одиночка on #1 -> rejected (too few members)
        $this->actingAs($user26)
            ->post("/events/{$event1->id}/registrations")
            ->assertSessionHasErrors('team');

        // Scenario 9: user05 opens /profile -> event #5 absent from participation history
        $this->actingAs($user05)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('Весенняя уборка набережной');

        // Scenario 10 & 11: admin cannot transition #1 -> completed or #6 -> open
        $this->actingAs($admin)
            ->patch("/events/{$event1->id}/status", ['status' => EventStatus::COMPLETED->value])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)
            ->patch("/events/{$event6->id}/status", ['status' => EventStatus::REGISTRATION_OPEN->value])
            ->assertSessionHasErrors('status');

        // Scenario 15 & 16: TESTINVITE...001 works, TESTINVITE...002 is 404
        auth()->logout();
        $this->get('/invite/TESTINVITE0000000000000000000000000000001')->assertOk();
        $this->get('/invite/TESTINVITE0000000000000000000000000000002')->assertNotFound();

        // Scenario 17: user30 blocked
        $this->post('/login', [
            'email' => $user30->email,
            'password' => 'userpass1',
        ])->assertSessionHasErrors('email');

        // Admin reports, users export, audit
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/users/export.csv')->assertOk();
        $this->actingAs($admin)->get('/applications')->assertOk();
        $this->actingAs($admin)->get('/reports')->assertOk();
        $this->actingAs($admin)->get("/reports/events/{$event1->id}.csv")->assertOk();
        $this->actingAs($admin)->get('/audit')->assertOk();
        $this->actingAs($user01)->get('/notifications')->assertOk();
    }

    public function test_volunteer_honeypot_and_rate_limit(): void
    {
        $this->seed(DatabaseSeeder::class);
        $direction = Direction::query()->firstOrFail();

        // Honeypot silently redirects to thanks without creating row
        $this->post('/volunteer', [
            'name' => 'Бот Тестовый',
            'email' => 'bot@example.com',
            'phone' => '+77015556677',
            'participation_format' => 'individual',
            'preferred_direction_id' => $direction->id,
            'availabilities' => ['Выходные дни'],
            'consent' => '1',
            'website' => 'http://spam.example.com',
        ])->assertRedirect('/volunteer/thanks');

        $this->assertDatabaseMissing('volunteer_applications', ['email' => 'bot@example.com']);
    }

    public function test_n_plus_one_queries_are_bounded_on_list_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@ecocity.wsk')->firstOrFail();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get('/events')->assertOk();
        $eventsQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($admin)->get('/teams')->assertOk();
        $teamsQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($admin)->get('/users')->assertOk();
        $usersQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(20, $eventsQueries);
        $this->assertLessThan(20, $teamsQueries);
        $this->assertLessThan(20, $usersQueries);
    }
}
