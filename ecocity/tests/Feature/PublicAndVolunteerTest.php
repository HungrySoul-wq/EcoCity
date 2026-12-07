<?php

namespace Tests\Feature;

use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicAndVolunteerTest extends TestCase
{
    public function test_public_pages_and_seo_endpoints_are_accessible(): void
    {
        $this->get('/')->assertOk()->assertSee('EcoCity');
        $this->get('/about')->assertOk()->assertSee('EcoCity в цифрах');
        $this->get('/events')->assertOk();
        $this->get('/volunteer')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
    }

    public function test_volunteer_application_submission_honeypot_duplicate_and_review(): void
    {
        Mail::fake();
        $dir = Direction::first();

        // 1. Valid submission
        $response = $this->post('/volunteer', [
            'full_name' => 'Алия Каримова',
            'email' => 'aliya@example.kz',
            'phone' => '+7 (705) 555-44-33',
            'participation_format' => 'individual',
            'direction_id' => $dir->id,
            'preferred_times' => ['weekends'],
            'consent' => '1',
        ]);
        $response->assertRedirect('/volunteer/thanks');
        $this->assertDatabaseHas('volunteer_applications', ['email' => 'aliya@example.kz', 'status' => 'pending']);

        // 2. Duplicate pending email is rejected
        $this->post('/volunteer', [
            'full_name' => 'Алия Каримова',
            'email' => 'ALIYA@example.kz',
            'phone' => '+7 (705) 555-44-33',
            'participation_format' => 'individual',
            'direction_id' => $dir->id,
            'preferred_times' => ['weekends'],
            'consent' => '1',
        ])->assertSessionHasErrors('email');

        // 3. Honeypot blocks bot
        $this->post('/volunteer', [
            'website' => 'http://spam.example.com',
            'full_name' => 'Бот',
            'email' => 'bot@example.kz',
            'phone' => '+77051112233',
            'participation_format' => 'individual',
            'direction_id' => $dir->id,
            'preferred_times' => ['weekends'],
            'consent' => '1',
        ])->assertSessionHasErrors('website');

        // 4. Admin approves application -> creates user with must_change_password and sends mail
        $admin = User::factory()->create(['is_admin' => true, 'phone' => '+77019998877']);
        $app = VolunteerApplication::where('email', 'aliya@example.kz')->firstOrFail();

        $this->actingAs($admin)
            ->post("/applications/{$app->id}/approve")
            ->assertRedirect("/applications/{$app->id}");

        $this->assertDatabaseHas('users', [
            'email' => 'aliya@example.kz',
            'must_change_password' => true,
        ]);
        Mail::assertSent(VolunteerApprovedMail::class);

        // 5. Reject workflow sends rejection email
        $app2 = new VolunteerApplication([
            'full_name' => 'Олег Сидоров',
            'email' => 'oleg@example.kz',
            'phone' => '+77057778899',
            'participation_format' => 'individual',
            'direction_id' => $dir->id,
        ]);
        $app2->status = VolunteerApplicationStatus::Pending;
        $app2->save();

        $this->actingAs($admin)
            ->post("/applications/{$app2->id}/reject", ['reject_reason' => 'Неверный контактный номер'])
            ->assertRedirect("/applications/{$app2->id}");

        Mail::assertSent(VolunteerRejectedMail::class);
    }
}
