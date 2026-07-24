<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'user@example.test',
            'password' => Hash::make('password'),
            'role' => 'warga',
            'tenant_id' => null,
            'is_active' => true,
        ], $attributes));
    }

    // --- Super Admin -------------------------------------------------------

    public function test_super_admin_login_form_is_accessible_on_platform_host(): void
    {
        $response = $this->get('http://platform.smartvillage.id/super-admin/login');

        $response->assertOk();
        $response->assertSee('Super Admin Login');
    }

    public function test_super_admin_can_log_in_via_super_admin_login(): void
    {
        $this->createUser([
            'email' => 'root@desaetam.id',
            'role' => 'super_admin',
        ]);

        $response = $this->post('http://platform.smartvillage.id/super-admin/login', [
            'email' => 'root@desaetam.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/super-admin');
        $this->assertAuthenticatedAs(User::where('email', 'root@desaetam.id')->first());
    }

    public function test_non_super_admin_cannot_log_in_via_super_admin_login(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'admin@desa.id',
            'role' => 'admin_desa',
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->post('http://platform.smartvillage.id/super-admin/login', [
            'email' => 'admin@desa.id',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // --- Admin Desa --------------------------------------------------------

    public function test_admin_desa_login_form_is_accessible_on_tenant_host(): void
    {
        $this->createTenant();

        $response = $this->get('http://desa-sukamaju.smartvillage.id/admin/login');

        $response->assertOk();
        $response->assertSee('Login Admin Desa');
    }

    public function test_admin_desa_can_log_in_via_tenant_admin_login(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'admin@desa-sukamaju.id',
            'role' => 'admin_desa',
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/admin/login', [
            'email' => 'admin@desa-sukamaju.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs(User::where('email', 'admin@desa-sukamaju.id')->first());
    }

    public function test_admin_desa_from_other_tenant_cannot_log_in(): void
    {
        $tenant = $this->createTenant();
        $otherTenant = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $this->createUser([
            'email' => 'admin@desa-lain.id',
            'role' => 'admin_desa',
            'tenant_id' => $otherTenant->id,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/admin/login', [
            'email' => 'admin@desa-lain.id',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // --- Warga -------------------------------------------------------------

    public function test_warga_login_form_is_accessible_on_tenant_host(): void
    {
        $this->createTenant();

        $response = $this->get('http://desa-sukamaju.smartvillage.id/login');

        $response->assertOk();
        $response->assertSee('Masuk Warga');
    }

    public function test_warga_can_log_in_via_tenant_login(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'warga@desa-sukamaju.id',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/login', [
            'email' => 'warga@desa-sukamaju.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs(User::where('email', 'warga@desa-sukamaju.id')->first());
    }

    public function test_warga_from_other_tenant_cannot_log_in(): void
    {
        $tenant = $this->createTenant();
        $otherTenant = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $this->createUser([
            'email' => 'warga@desa-lain.id',
            'role' => 'warga',
            'tenant_id' => $otherTenant->id,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/login', [
            'email' => 'warga@desa-lain.id',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // --- Inactive / Wrong password ----------------------------------------

    public function test_inactive_user_cannot_log_in(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'inactive@desa-sukamaju.id',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
            'is_active' => false,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/login', [
            'email' => 'inactive@desa-sukamaju.id',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_returns_errors(): void
    {
        $tenant = $this->createTenant();
        $this->createUser([
            'email' => 'warga@desa-sukamaju.id',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/login', [
            'email' => 'warga@desa-sukamaju.id',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // --- Logout ------------------------------------------------------------

    public function test_warga_logout_works(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser([
            'email' => 'warga@desa-sukamaju.id',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($user);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_desa_logout_works(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser([
            'email' => 'admin@desa-sukamaju.id',
            'role' => 'admin_desa',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($user);

        $response = $this->post('http://desa-sukamaju.smartvillage.id/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_super_admin_logout_works(): void
    {
        $user = $this->createUser([
            'email' => 'root@desaetam.id',
            'role' => 'super_admin',
        ]);

        $this->actingAs($user);

        $response = $this->post('http://platform.smartvillage.id/super-admin/logout');

        $response->assertRedirect('/super-admin/login');
        $this->assertGuest();
    }
}
