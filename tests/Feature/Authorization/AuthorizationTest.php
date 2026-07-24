<?php

namespace Tests\Feature\Authorization;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Routes used by the middleware tests below. Defining them inline keeps
        // the assertions independent of whichever production routes exist.
        Route::middleware(['web', 'role:admin_desa'])
            ->get('/__test/admin', fn () => 'admin-ok')
            ->name('test.admin');

        Route::middleware(['web', 'identify.tenant', 'tenant.access'])
            ->get('/__test/tenant-area', fn () => 'tenant-ok')
            ->name('test.tenant');
    }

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
            'email' => 'user'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => null,
            'is_active' => true,
        ], $attributes));
    }

    // --- Gate registrations -----------------------------------------------

    public function test_super_admin_passes_any_registered_gate(): void
    {
        $superAdmin = $this->createUser(['role' => AuthService::ROLE_SUPER_ADMIN]);

        // Iterate every distinct permission that should be wired as a Gate.
        $permissions = collect(AuthService::ROLE_PERMISSIONS)
            ->flatten()
            ->reject(fn ($p) => $p === '*')
            ->unique()
            ->values()
            ->all();

        $this->assertNotEmpty($permissions, 'Expected at least one non-wildcard permission.');

        foreach ($permissions as $permission) {
            $this->assertTrue(
                Gate::forUser($superAdmin)->allows($permission),
                "Super admin should be allowed permission: {$permission}"
            );
        }
    }

    public function test_gate_denies_warga_manage_news(): void
    {
        $tenant = $this->createTenant();
        $warga = $this->createUser([
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        app()->instance('currentTenant', $tenant);

        $this->assertFalse(Gate::forUser($warga)->allows('manage_news'));
    }

    public function test_gate_allows_admin_desa_manage_news_for_own_tenant(): void
    {
        $tenant = $this->createTenant();
        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        app()->instance('currentTenant', $tenant);

        $this->assertTrue(Gate::forUser($admin)->allows('manage_news'));
    }

    public function test_gate_denies_admin_desa_manage_news_for_other_tenant(): void
    {
        $ownTenant = $this->createTenant();
        $otherTenant = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $ownTenant->id,
        ]);

        // Bind a foreign tenant as the active context.
        app()->instance('currentTenant', $otherTenant);

        $this->assertFalse(Gate::forUser($admin)->allows('manage_news'));
    }

    // --- RoleMiddleware ----------------------------------------------------

    public function test_role_middleware_allows_admin_desa_through_admin_route(): void
    {
        $tenant = $this->createTenant();
        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($admin)
            ->get('http://desa-sukamaju.smartvillage.id/__test/admin');

        $response->assertOk();
        $response->assertSeeText('admin-ok');
    }

    public function test_role_middleware_blocks_warga_from_admin_route(): void
    {
        $tenant = $this->createTenant();
        $warga = $this->createUser([
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($warga)
            ->get('http://desa-sukamaju.smartvillage.id/__test/admin');

        $response->assertForbidden();
    }

    public function test_role_middleware_blocks_super_admin_from_admin_desa_only_route(): void
    {
        $this->createTenant();
        $superAdmin = $this->createUser(['role' => AuthService::ROLE_SUPER_ADMIN]);

        $response = $this->actingAs($superAdmin)
            ->get('http://desa-sukamaju.smartvillage.id/__test/admin');

        $response->assertForbidden();
    }

    public function test_role_middleware_redirects_unauthenticated_user_to_login(): void
    {
        $this->createTenant();

        $response = $this->get('http://desa-sukamaju.smartvillage.id/__test/admin');

        $response->assertRedirect('/login');
    }

    // --- EnsureTenantAccess ------------------------------------------------

    public function test_tenant_access_allows_admin_desa_on_own_tenant_domain(): void
    {
        $tenant = $this->createTenant();
        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($admin)
            ->get('http://desa-sukamaju.smartvillage.id/__test/tenant-area');

        $response->assertOk();
        $response->assertSeeText('tenant-ok');
    }

    public function test_tenant_access_blocks_admin_desa_from_other_tenant_domain(): void
    {
        $ownTenant = $this->createTenant();
        $otherTenant = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $admin = $this->createUser([
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $otherTenant->id,
        ]);

        $response = $this->actingAs($admin)
            ->get('http://desa-sukamaju.smartvillage.id/__test/tenant-area');

        $response->assertForbidden();
    }

    public function test_tenant_access_passes_super_admin_through_any_tenant_domain(): void
    {
        $this->createTenant();
        $superAdmin = $this->createUser(['role' => AuthService::ROLE_SUPER_ADMIN]);

        $response = $this->actingAs($superAdmin)
            ->get('http://desa-sukamaju.smartvillage.id/__test/tenant-area');

        $response->assertOk();
        $response->assertSeeText('tenant-ok');
    }
}
