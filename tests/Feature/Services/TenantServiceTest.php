<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\TenantServiceInterface;
use App\Models\News;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillageStatistic;
use App\Services\FeatureFlagService;
use App\Services\TenantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TenantServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TenantService
    {
        return app(TenantService::class);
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
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
            'hero_title' => 'Selamat Datang',
            'logo' => 'tenants/1/logo.png',
        ], $overrides));
    }

    /**
     * Helper for creating tenant-scoped models from outside the request
     * lifecycle. Binding and unbinding `currentTenant` lets us safely use
     * BelongsToTenant's auto-assignment without leaking tenant context
     * across tests.
     */
    private function asTenant(Tenant $tenant, callable $callback): mixed
    {
        app()->instance('currentTenant', $tenant);

        try {
            return $callback();
        } finally {
            app()->forgetInstance('currentTenant');
        }
    }

    // --- container binding ------------------------------------------------

    public function test_container_resolves_tenant_service_via_interface(): void
    {
        $resolved = app(TenantServiceInterface::class);

        $this->assertInstanceOf(TenantService::class, $resolved);
    }

    // --- findByDomain / findBySlug ----------------------------------------

    public function test_find_by_domain_matches_case_insensitively(): void
    {
        $tenant = $this->createTenant([
            'domain' => 'Desa-Sukamaju.SmartVillage.ID',
        ]);

        $found = $this->service()->findByDomain('desa-sukamaju.smartvillage.id');
        $this->assertNotNull($found);
        $this->assertSame($tenant->id, $found->id);

        $foundUpper = $this->service()->findByDomain('DESA-SUKAMAJU.SMARTVILLAGE.ID');
        $this->assertNotNull($foundUpper);
        $this->assertSame($tenant->id, $foundUpper->id);
    }

    public function test_find_by_domain_returns_null_when_not_found(): void
    {
        $this->createTenant();

        $this->assertNull($this->service()->findByDomain('unknown.example.com'));
    }

    public function test_find_by_slug_returns_matching_tenant(): void
    {
        $tenant = $this->createTenant(['slug' => 'desa-sumber-rejeki']);

        $found = $this->service()->findBySlug('desa-sumber-rejeki');

        $this->assertNotNull($found);
        $this->assertSame($tenant->id, $found->id);
    }

    public function test_find_by_slug_returns_null_when_not_found(): void
    {
        $this->createTenant();

        $this->assertNull($this->service()->findBySlug('unknown-slug'));
    }

    // --- create -----------------------------------------------------------

    public function test_create_persists_tenant_and_applies_plan_defaults(): void
    {
        $tenant = $this->service()->create([
            'name' => 'Desa Mekar Jaya',
            'slug' => 'desa-mekar-jaya',
            'domain' => 'desa-mekar-jaya.smartvillage.id',
            'subscription_plan' => 'starter',
        ]);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'slug' => 'desa-mekar-jaya',
            'subscription_plan' => 'starter',
        ]);

        $this->assertSame(
            [
                'chatbot' => true,
                'marketplace_umkm' => true,
                'advanced_analytics' => true,
            ],
            $tenant->features_enabled
        );
    }

    public function test_create_falls_back_to_free_plan_defaults_when_plan_omitted(): void
    {
        $tenant = $this->service()->create([
            'name' => 'Desa Default',
            'slug' => 'desa-default',
            'domain' => 'desa-default.smartvillage.id',
        ]);

        $this->assertSame(['chatbot' => true], $tenant->features_enabled);
        // Migration default for subscription_plan is 'free'.
        $this->assertSame(FeatureFlagService::PLAN_FREE, $tenant->subscription_plan);
    }

    // --- update -----------------------------------------------------------

    public function test_update_persists_changes_and_invalidates_branding_cache(): void
    {
        $tenant = $this->createTenant();
        $cacheKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);

        // Prime the branding cache.
        $this->service()->getBranding($tenant);
        $this->assertTrue(Cache::has($cacheKey));

        $updated = $this->service()->update($tenant, [
            'primary_color' => '#ef4444',
            'hero_title' => 'Selamat Datang di Desa',
        ]);

        $this->assertSame('#ef4444', $updated->primary_color);
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'primary_color' => '#ef4444',
        ]);
        $this->assertFalse(
            Cache::has($cacheKey),
            'Branding cache should be invalidated after update.'
        );
    }

    // --- activate / deactivate -------------------------------------------

    public function test_activate_sets_is_active_true_and_clears_branding_cache(): void
    {
        $tenant = $this->createTenant(['is_active' => false]);
        $cacheKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);

        $this->service()->getBranding($tenant);
        $this->assertTrue(Cache::has($cacheKey));

        $this->service()->activate($tenant);

        $this->assertTrue($tenant->fresh()->is_active);
        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_deactivate_sets_is_active_false_and_clears_branding_cache(): void
    {
        $tenant = $this->createTenant(['is_active' => true]);
        $cacheKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);

        $this->service()->getBranding($tenant);
        $this->assertTrue(Cache::has($cacheKey));

        $this->service()->deactivate($tenant);

        $this->assertFalse($tenant->fresh()->is_active);
        $this->assertFalse(Cache::has($cacheKey));
    }

    // --- getBranding ------------------------------------------------------

    public function test_get_branding_returns_expected_payload(): void
    {
        $tenant = $this->createTenant([
            'navbar_config' => [
                ['label' => 'Beranda', 'url' => '/'],
                ['label' => 'Berita', 'url' => '/berita'],
            ],
        ]);

        $branding = $this->service()->getBranding($tenant);

        $this->assertSame(
            [
                'logo',
                'primary_color',
                'secondary_color',
                'hero_title',
                'hero_video',
                'navbar_config',
            ],
            array_keys($branding)
        );
        $this->assertSame('#10b981', $branding['primary_color']);
        $this->assertSame('#059669', $branding['secondary_color']);
        $this->assertSame('Selamat Datang', $branding['hero_title']);
        $this->assertSame('tenants/1/logo.png', $branding['logo']);
        $this->assertCount(2, $branding['navbar_config']);
    }

    public function test_get_branding_caches_result_for_thirty_minutes(): void
    {
        $tenant = $this->createTenant();

        $first = $this->service()->getBranding($tenant);

        // Mutate the underlying record bypassing the service so any non-cached
        // read would clearly differ.
        Tenant::withoutEvents(function () use ($tenant) {
            $tenant->forceFill(['primary_color' => '#ffffff'])->save();
        });

        $second = $this->service()->getBranding($tenant);

        $this->assertSame($first, $second, 'Cached branding should be returned within TTL.');
        $this->assertSame('#10b981', $second['primary_color']);

        $cacheKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);
        $this->assertTrue(Cache::has($cacheKey));
    }

    // --- getStatistics ----------------------------------------------------

    public function test_get_statistics_returns_expected_fields_with_zero_defaults(): void
    {
        $tenant = $this->createTenant();

        $stats = $this->service()->getStatistics($tenant);

        $this->assertSame(
            [
                'population',
                'total_umkm',
                'total_news',
                'total_reports',
                'storage_used_bytes',
            ],
            array_keys($stats)
        );
        $this->assertSame(0, $stats['population']);
        $this->assertSame(0, $stats['total_umkm']);
        $this->assertSame(0, $stats['total_news']);
        $this->assertSame(0, $stats['total_reports']);
        $this->assertSame(0, $stats['storage_used_bytes']);
    }

    public function test_get_statistics_aggregates_counts_and_latest_population(): void
    {
        $tenant = $this->createTenant([
            'storage_used_bytes' => 12345,
        ]);

        $author = User::create([
            'name' => 'Author',
            'email' => 'author@example.com',
            'password' => 'secret-password',
            'role' => 'admin_desa',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $reporter = User::create([
            'name' => 'Reporter',
            'email' => 'reporter@example.com',
            'password' => 'secret-password',
            'role' => 'warga',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $this->asTenant($tenant, function () use ($author, $reporter) {
            // 2 news, 3 umkm, 1 report
            News::create([
                'author_id' => $author->id,
                'title' => 'Berita 1',
                'slug' => 'berita-1',
                'content' => 'Isi berita 1',
            ]);
            News::create([
                'author_id' => $author->id,
                'title' => 'Berita 2',
                'slug' => 'berita-2',
                'content' => 'Isi berita 2',
            ]);

            Umkm::create([
                'name' => 'UMKM A',
                'owner_name' => 'Owner A',
                'phone' => '08123456789',
                'category' => 'makanan',
            ]);
            Umkm::create([
                'name' => 'UMKM B',
                'owner_name' => 'Owner B',
                'phone' => '08123456788',
                'category' => 'kerajinan',
            ]);
            Umkm::create([
                'name' => 'UMKM C',
                'owner_name' => 'Owner C',
                'phone' => '08123456787',
                'category' => 'jasa',
            ]);

            Report::create([
                'reporter_id' => $reporter->id,
                'title' => 'Laporan',
                'description' => 'Deskripsi laporan',
                'category' => 'infrastruktur',
            ]);

            // Two yearly statistics rows; the latest year wins.
            VillageStatistic::create([
                'total_population' => 1000,
                'year' => 2024,
            ]);
            VillageStatistic::create([
                'total_population' => 1500,
                'year' => 2025,
            ]);
        });

        $stats = $this->service()->getStatistics($tenant);

        $this->assertSame(1500, $stats['population']);
        $this->assertSame(3, $stats['total_umkm']);
        $this->assertSame(2, $stats['total_news']);
        $this->assertSame(1, $stats['total_reports']);
        $this->assertSame(12345, $stats['storage_used_bytes']);
    }

    public function test_get_statistics_does_not_count_other_tenants_data(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $authorB = User::create([
            'name' => 'Author B',
            'email' => 'author-b@example.com',
            'password' => 'secret-password',
            'role' => 'admin_desa',
            'tenant_id' => $tenantB->id,
            'is_active' => true,
        ]);

        $this->asTenant($tenantB, function () use ($authorB) {
            News::create([
                'author_id' => $authorB->id,
                'title' => 'Berita Lain',
                'slug' => 'berita-lain',
                'content' => 'Isi',
            ]);
            Umkm::create([
                'name' => 'UMKM Lain',
                'owner_name' => 'Owner Lain',
                'phone' => '08123456786',
                'category' => 'makanan',
            ]);
        });

        $statsA = $this->service()->getStatistics($tenantA);

        $this->assertSame(0, $statsA['total_news']);
        $this->assertSame(0, $statsA['total_umkm']);
    }
}
