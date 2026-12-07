<?php

namespace Tests\Feature\Auth;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneNormalizationTest extends TestCase
{
    #[DataProvider('phoneFormatsProvider')]
    public function test_phone_in_different_formats_is_saved_normalized(string $inputPhone): void
    {
        $response = $this->post('/register', [
            'name' => 'Тимур Ахметов',
            'email' => 'timur_'.md5($inputPhone).'@ecocity.wsk',
            'phone' => $inputPhone,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/teams');

        $this->assertDatabaseHas('users', [
            'email' => 'timur_'.md5($inputPhone).'@ecocity.wsk',
            'phone' => '+77011234567',
        ]);
    }

    public static function phoneFormatsProvider(): array
    {
        return [
            ['+7 (701) 123-45-67'],
            ['87011234567'],
            ['7 701 123 45 67'],
            ['+77011234567'],
        ];
    }
}
