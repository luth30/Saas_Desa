<?php

namespace Tests\Feature\Middleware;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class IdentifyTenantTest extends TestCase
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

    public function test_resolves_active_tenant_by_domain(): void
    {
        $tenant = $this->createTenant();

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        // Should not be 404 or 503 — tenant resolved successfully
        $response->assertOk();
    }

    public function test_returns_404_when_domain_not_found(): void
    {
        $response = $this->get('http://unknown-domain.smartvillage.id/');

        $response->assertStatus(404);
    }

    public function test_returns_503_when_tenant_is_inactive(): void
    {
        $this->createTenant(['is_active' => false]);

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        $response->assertStatus(503);
    }

    public function test_returns_503_when_subscription_expired(): void
    {
        $this->createTenant([
            'subscription_expires_at' => now()->subDay(),
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        $response->assertStatus(503);
    }

    public function test_allows_tenant_with_null_subscription_expires_at(): void
    {
        $this->createTenant(['subscription_expires_at' => null]);

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        $response->assertOk();
    }

    public function test_allows_tenant_with_future_subscription(): void
    {
        $this->createTenant([
            'subscription_expires_at' => now()->addMonth(),
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        $response->assertOk();
    }

    public function test_bypasses_tenant_resolution_for_super_admin_routes(): void
    {
        // No tenant exists for this domain, but super-admin routes should bypass resolution
        $response = $this->get('http://platform.smartvillage.id/super-admin');

        // The middleware should not abort with 404 "Desa tidak ditemukan"
        // It may return 404 because the route doesn't exist, but the response body
        // should NOT contain the tenant resolution error message
        $this->assertNotEquals(503, $response->getStatusCode());
        if ($response->getStatusCode() === 404) {
            $this->assertStringNotContainsString(
                'Desa tidak ditemukan',
                $response->getContent(),
                'Super admin route should bypass tenant resolution'
            );
        }
    }

    public function test_caches_tenant_after_first_resolution(): void
    {
        $tenant = $this->createTenant();

        // First request — resolves from DB and caches
        $this->get('http://desa-sukamaju.smartvillage.id/');

        // Verify the tenant is now in cache
        $cached = Cache::get('tenant:domain:desa-sukamaju.smartvillage.id');
        $this->assertNotNull($cached);
        $this->assertEquals($tenant->id, $cached->id);
    }

    public function test_domain_matching_is_case_insensitive(): void
    {
        $this->createTenant(['domain' => 'Desa-Sukamaju.SmartVillage.ID']);

        $response = $this->get('http://desa-sukamaju.smartvillage.id/');

        $response->assertOk();
    }

    public function test_binds_tenant_to_app_container(): void
    {
        $tenant = $this->createTenant();

        $this->get('http://desa-sukamaju.smartvillage.id/');

        $this->assertTrue(app()->bound('currentTenant'));
        $this->assertEquals($tenant->id, app('currentTenant')->id);
    }
}
