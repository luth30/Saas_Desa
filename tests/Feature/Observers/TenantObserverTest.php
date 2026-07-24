<?php

namespace Tests\Feature\Observers;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TenantObserverTest extends TestCase
{
    use RefreshDatabase;

    private const CACHE_PREFIX = 'tenant:domain:';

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

    private function primeDomainCache(string $domain, Tenant $tenant): void
    {
        Cache::put(
            self::CACHE_PREFIX . strtolower($domain),
            $tenant,
            3600
        );
    }

    public function test_updating_is_active_forgets_domain_cache(): void
    {
        $tenant = $this->createTenant();
        $this->primeDomainCache($tenant->domain, $tenant);

        $this->assertNotNull(Cache::get(self::CACHE_PREFIX . strtolower($tenant->domain)));

        $tenant->update(['is_active' => false]);

        $this->assertNull(
            Cache::get(self::CACHE_PREFIX . strtolower($tenant->domain)),
            'Cache for the tenant domain should be forgotten after is_active changes.'
        );
    }

    public function test_updating_domain_forgets_both_old_and_new_domain_cache(): void
    {
        $tenant = $this->createTenant(['domain' => 'old-domain.smartvillage.id']);

        // Prime cache for both old and new domains
        $this->primeDomainCache('old-domain.smartvillage.id', $tenant);
        $this->primeDomainCache('new-domain.smartvillage.id', $tenant);

        $this->assertNotNull(Cache::get(self::CACHE_PREFIX . 'old-domain.smartvillage.id'));
        $this->assertNotNull(Cache::get(self::CACHE_PREFIX . 'new-domain.smartvillage.id'));

        $tenant->update(['domain' => 'new-domain.smartvillage.id']);

        $this->assertNull(
            Cache::get(self::CACHE_PREFIX . 'old-domain.smartvillage.id'),
            'Cache for the OLD domain should be forgotten after domain change.'
        );
        $this->assertNull(
            Cache::get(self::CACHE_PREFIX . 'new-domain.smartvillage.id'),
            'Cache for the NEW domain should be forgotten after domain change.'
        );
    }

    public function test_deleting_tenant_forgets_domain_cache(): void
    {
        $tenant = $this->createTenant();
        $this->primeDomainCache($tenant->domain, $tenant);

        $this->assertNotNull(Cache::get(self::CACHE_PREFIX . strtolower($tenant->domain)));

        $tenant->delete();

        $this->assertNull(
            Cache::get(self::CACHE_PREFIX . strtolower($tenant->domain)),
            'Cache for the tenant domain should be forgotten after deletion.'
        );
    }

    public function test_updating_tenant_also_invalidates_associated_tenant_domain_caches(): void
    {
        $tenant = $this->createTenant();
        $customDomain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
            'is_primary' => false,
            'dns_verified' => true,
            'ssl_active' => true,
            'verified_at' => now(),
        ]);

        $this->primeDomainCache($tenant->domain, $tenant);
        $this->primeDomainCache($customDomain->domain, $tenant);

        $tenant->update(['is_active' => false]);

        $this->assertNull(Cache::get(self::CACHE_PREFIX . strtolower($tenant->domain)));
        $this->assertNull(
            Cache::get(self::CACHE_PREFIX . strtolower($customDomain->domain)),
            'Cache for additional tenant domains should be invalidated when the parent tenant is updated.'
        );
    }

    public function test_updating_tenant_domain_record_forgets_its_cache(): void
    {
        $tenant = $this->createTenant();
        $customDomain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'old-custom.example.com',
            'is_primary' => false,
            'dns_verified' => true,
            'ssl_active' => true,
            'verified_at' => now(),
        ]);

        $this->primeDomainCache('old-custom.example.com', $tenant);
        $this->primeDomainCache('new-custom.example.com', $tenant);

        $customDomain->update(['domain' => 'new-custom.example.com']);

        $this->assertNull(Cache::get(self::CACHE_PREFIX . 'old-custom.example.com'));
        $this->assertNull(Cache::get(self::CACHE_PREFIX . 'new-custom.example.com'));
    }

    public function test_deleting_tenant_domain_record_forgets_its_cache(): void
    {
        $tenant = $this->createTenant();
        $customDomain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => 'custom.example.com',
            'is_primary' => false,
            'dns_verified' => true,
            'ssl_active' => true,
            'verified_at' => now(),
        ]);

        $this->primeDomainCache('custom.example.com', $tenant);

        $customDomain->delete();

        $this->assertNull(Cache::get(self::CACHE_PREFIX . 'custom.example.com'));
    }
}
