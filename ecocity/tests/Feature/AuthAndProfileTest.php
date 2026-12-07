<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    public function test_registration_login_rate_limiting_and_forced_password_change(): void
    {
        // Self-registration
        $this->post('/register', [
            'name' => 'Тест Волонтёр',
            'email' => 'newuser@ecocity.wsk',
            'phone' => '87021234567',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'consent' => '1',
        ])->assertRedirect('/profile');

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@ecocity.wsk',
            'phone' => '+77021234567',
            'is_admin' => false,
        ]);

        $this->post('/logout')->assertRedirect('/');

        // Brute-force login rate limiter
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'newuser@ecocity.wsk',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'newuser@ecocity.wsk',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        // User with must_change_password is redirected to /profile/password
        $tempUser = User::factory()->create([
            'email' => 'temp@ecocity.wsk',
            'phone' => '+77029990000',
            'password' => Hash::make('temppass1'),
            'must_change_password' => true,
        ]);

        $this->actingAs($tempUser)
            ->get('/teams')
            ->assertRedirect('/profile/password');

        $this->actingAs($tempUser)
            ->put('/profile/password', [
                'current_password' => 'temppass1',
                'password' => 'newstrongpass1',
                'password_confirmation' => 'newstrongpass1',
            ])
            ->assertRedirect('/profile');

        $this->assertFalse($tempUser->fresh()->must_change_password);
    }

    public function test_blocked_user_cannot_login_and_is_logged_out(): void
    {
        $user = User::factory()->create([
            'email' => 'blocked@ecocity.wsk',
            'phone' => '+77028887766',
            'password' => Hash::make('userpass1'),
            'blocked_at' => now('UTC'),
            'block_reason' => 'Нарушение правил',
        ]);

        $this->post('/login', [
            'email' => 'blocked@ecocity.wsk',
            'password' => 'userpass1',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect('/login');
    }
}
