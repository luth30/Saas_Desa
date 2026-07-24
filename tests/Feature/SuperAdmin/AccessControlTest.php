<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Integration coverage for the Super Admin Console access control rules
 * (Requirements 12.1, 12.2). The console lives under `/super-admin` and
 * must:
 *
 * - Redirect unauthenticated requests to `/super-admin/login` (so the
 *   console's existence is not leaked through different login URLs).
 * - Redirect authenticated non-super_admin users to `/super-admin/login`
 *   without revealing that the console exists (no 404, no 403).
 * - Serve the console to authenticated `super_admin` users.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Test',
            'slug' => 'desa-test',
            'domain' => 'desa-test.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'user'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => null,
            'is_active' => true,
        ], $attributes));
    }

    public function test_unauthenticated_user_is_redirected_to_super_admin_login(): void
    {
        $response = $this->get('/super-admin');

        $response->assertRedirect('/super-admin/login');
    }

    public function test_admin_desa_user_is_redirected_to_super_admin_login_without_revealing_console(): void
    {
        $tenant = $this->createTenant();
        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($admin)->get('/super-admin');

        // Redirect, not 403 — Requirement 12.2 forbids leaking that the
        // console exists.
        $response->assertRedirect('/super-admin/login');
    }

    public function test_warga_user_is_redirected_to_super_admin_login_without_revealing_console(): void
    {
        $tenant = $this->createTenant();
        $warga = $this->createUser([
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($warga)->get('/super-admin');

        $response->assertRedirect('/super-admin/login');
    }

    public function test_super_admin_can_reach_console_dashboard(): void
    {
        $superAdmin = $this->createUser([
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
        ]);

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertOk();
    }

    public function test_super_admin_login_is_publicly_accessible(): void
    {
        // Logged-out users must be able to reach the login form, otherwise
        // they could never sign in.
        $response = $this->get('/super-admin/login');

        $response->assertOk();
    }
}
