<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class AdminReportsAuditSecurityTest extends TestCase
{
    public function test_rbac_security_headers_reports_csv_exports_and_audit(): void
    {
        $this->seed(DatabaseSeeder::class);

        $regularUser = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        // Security headers check
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // RBAC denies regular user from admin endpoints
        $this->actingAs($regularUser)->get('/users')->assertForbidden();
        $this->actingAs($regularUser)->get('/reports')->assertForbidden();
        $this->actingAs($regularUser)->get('/audit')->assertForbidden();
        $this->actingAs($regularUser)->get('/events/new')->assertForbidden();

        // Admin views reports, audit, users and downloads CSVs
        $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('Топ-10 самых активных волонтёров');
        $this->actingAs($admin)->get('/audit')->assertOk();
        $this->actingAs($admin)->get('/users/export.csv')->assertOk();
    }
}
