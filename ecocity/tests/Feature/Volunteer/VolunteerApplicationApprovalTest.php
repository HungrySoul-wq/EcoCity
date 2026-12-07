<?php

namespace Tests\Feature\Volunteer;

use App\Enums\TeamJoinRequestStatus;
use App\Enums\VolunteerApplicationStatus;
use App\Enums\VolunteerParticipationFormat;
use App\Mail\VolunteerApplicationApprovedMail;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerApplicationApprovalTest extends TestCase
{
    public function test_approving_volunteer_application_creates_user_sends_mail_and_creates_team_join_request(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $direction = $this->createDirection();
        $teamData = $this->createTeamWithMembers(3, 'Зелёный свет');

        $application = VolunteerApplication::query()->create([
            'name' => 'Алия Нурланова',
            'email' => 'aliya@ecocity.wsk',
            'phone' => '+77012223344',
            'participation_format' => VolunteerParticipationFormat::TEAM->value,
            'team_name' => '  зелёный   свет ',
            'preferred_direction_id' => $direction->id,
            'consent_at' => now(),
            'status' => VolunteerApplicationStatus::PENDING->value,
        ]);

        $this->actingAs($admin)
            ->post("/applications/{$application->id}/approve")
            ->assertRedirect("/applications/{$application->id}");

        $createdUser = User::query()->where('email', 'aliya@ecocity.wsk')->firstOrFail();
        $this->assertTrue($createdUser->must_change_temp_password);

        $this->assertDatabaseHas('volunteer_applications', [
            'id' => $application->id,
            'status' => VolunteerApplicationStatus::APPROVED->value,
            'created_user_id' => $createdUser->id,
        ]);

        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $teamData['team']->id,
            'user_id' => $createdUser->id,
            'status' => TeamJoinRequestStatus::PENDING->value,
        ]);

        Mail::assertSent(VolunteerApplicationApprovedMail::class, function (VolunteerApplicationApprovedMail $mail) {
            return $mail->hasTo('aliya@ecocity.wsk')
                && strlen($mail->temporaryPassword) === 12;
        });
    }
}
