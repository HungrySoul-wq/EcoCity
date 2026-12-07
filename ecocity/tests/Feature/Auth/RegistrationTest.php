<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    public function test_registration_with_existing_email_in_different_case_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'volunteer@ecocity.wsk',
            'phone' => '+77011112233',
        ]);

        $response = $this->post('/register', [
            'name' => 'Айгерим Садыкова',
            'email' => 'VOLUNTEER@ECOCITY.WSK',
            'phone' => '+7 (701) 999-88-77',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::query()->where('email', 'volunteer@ecocity.wsk')->count());
        $this->assertGuest();
    }

    public function test_blocked_user_cannot_login(): void
    {
        User::factory()->blocked('Нарушение правил')->create([
            'email' => 'blocked@ecocity.wsk',
        ]);

        $response = $this->post('/login', [
            'email' => 'blocked@ecocity.wsk',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Ваша учётная запись заблокирована',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }
}
