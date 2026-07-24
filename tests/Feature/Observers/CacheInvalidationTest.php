<?php

namespace Tests\Feature\Observers;

use App\Livewire\AdminDesa\Dashboard;
use App\Models\News;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Tests cache invalidation across all services per Requirements 26.1–26.7.
 *
 * Verifies that:
 * - Dashboard stats are cached for 15 minutes per tenant (26.3)
 * - Cache is invalidated when dashboard-affecting records change (26.7)
 * - Branding cache is invalidated on tenant branding field changes (26.2, 26.7)
 * - Analytics cache is invalidated on relevant model events (26.5, 26.7)
 */
class CacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Test',
            'slug' => 'desa-test-' . uniqid(),
            'domain' => 'desa-test-' . uniqid() . '.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function createUser(Tenant $tenant, string $role = 'warga'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => 'user-' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
            'role' => $role,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);
    }

    // ---------------------------------------------------------------
    // Dashboard stats cache (Requirement 26.3)
    // ---------------------------------------------------------------

    public function test_dashboard_stats_cache_key_format(): void
    {
        $this->assertEquals('tenant:%d:dashboard:stats', Dashboard::STATS_CACHE_KEY);
        $this->assertEquals('tenant:%d:dashboard:recent_reports', Dashboard::RECENT_REPORTS_CACHE_KEY);
    }

    public function test_dashboard_stats_cache_ttl_is_15_minutes(): void
    {
        $this->assertEquals(900, Dashboard::STATS_CACHE_TTL);
    }

    public function test_news_creation_invalidates_dashboard_cache(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser($tenant, 'admin_desa');

        // Prime the dashboard cache
        $cacheKey = sprintf(Dashboard::STATS_CACHE_KEY, $tenant->id);
        Cache::put($cacheKey, ['cached' => true], 900);

        $this->assertNotNull(Cache::get($cacheKey));

        // Create a news article — should invalidate dashboard cache
        News::create([
            'tenant_id' => $tenant->id,
            'author_id' => $user->id,
            'title' => 'Test News',
            'slug' => 'test-news',
            'content' => 'Content here',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->assertNull(
            Cache::get($cacheKey),
            'Dashboard stats cache should be invalidated when a news article is created.'
        );
    }

    public function test_report_creation_invalidates_dashboard_cache(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser($tenant);

        $cacheKey = sprintf(Dashboard::STATS_CACHE_KEY, $tenant->id);
        $recentKey = sprintf(Dashboard::RECENT_REPORTS_CACHE_KEY, $tenant->id);
        Cache::put($cacheKey, ['cached' => true], 900);
        Cache::put($recentKey, ['cached' => true], 900);

        Report::create([
            'tenant_id' => $tenant->id,
            'reporter_id' => $user->id,
            'title' => 'Test Report',
            'description' => 'Description',
            'category' => 'infrastruktur',
            'status' => 'pending',
        ]);

        $this->assertNull(Cache::get($cacheKey));
        $this->assertNull(Cache::get($recentKey));
    }

    public function test_report_status_update_invalidates_dashboard_cache(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser($tenant);

        $report = Report::create([
            'tenant_id' => $tenant->id,
            'reporter_id' => $user->id,
            'title' => 'Test Report',
            'description' => 'Description',
            'category' => 'infrastruktur',
            'status' => 'pending',
        ]);

        // Prime cache after creation
        $cacheKey = sprintf(Dashboard::STATS_CACHE_KEY, $tenant->id);
        Cache::put($cacheKey, ['cached' => true], 900);

        // Update status — should invalidate
        $report->update(['status' => 'in_progress']);

        $this->assertNull(Cache::get($cacheKey));
    }

    public function test_umkm_creation_invalidates_dashboard_cache(): void
    {
        $tenant = $this->createTenant();

        $cacheKey = sprintf(Dashboard::STATS_CACHE_KEY, $tenant->id);
        Cache::put($cacheKey, ['cached' => true], 900);

        Umkm::create([
            'tenant_id' => $tenant->id,
            'name' => 'Test UMKM',
            'owner_name' => 'Owner',
            'phone' => '081234567890',
            'category' => 'makanan',
            'is_active' => true,
        ]);

        $this->assertNull(Cache::get($cacheKey));
    }

    // ---------------------------------------------------------------
    // Branding cache invalidation (Requirement 26.2, 26.7)
    // ---------------------------------------------------------------

    public function test_tenant_branding_update_invalidates_branding_cache(): void
    {
        $tenant = $this->createTenant();

        $brandingKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);
        Cache::put($brandingKey, ['cached_branding' => true], 1800);

        $this->assertNotNull(Cache::get($brandingKey));

        $tenant->update(['primary_color' => '#ff0000']);

        $this->assertNull(
            Cache::get($brandingKey),
            'Branding cache should be invalidated when primary_color changes.'
        );
    }

    public function test_tenant_logo_update_invalidates_branding_cache(): void
    {
        $tenant = $this->createTenant();

        $brandingKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);
        Cache::put($brandingKey, ['cached_branding' => true], 1800);

        $tenant->update(['logo' => 'new-logo.png']);

        $this->assertNull(Cache::get($brandingKey));
    }

    public function test_tenant_non_branding_update_does_not_invalidate_branding_cache(): void
    {
        $tenant = $this->createTenant();

        $brandingKey = sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id);
        Cache::put($brandingKey, ['cached_branding' => true], 1800);

        // Update a non-branding field
        $tenant->update(['phone' => '081234567890']);

        $this->assertNotNull(
            Cache::get($brandingKey),
            'Branding cache should NOT be invalidated when non-branding fields change.'
        );
    }

    // ---------------------------------------------------------------
    // Analytics cache invalidation (Requirement 26.5, 26.7)
    // ---------------------------------------------------------------

    public function test_news_creation_invalidates_analytics_cache(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser($tenant, 'admin_desa');

        Cache::put('analytics:metrics', ['cached' => true], 900);
        Cache::put('analytics:top_tenants', ['cached' => true], 900);
        Cache::put('analytics:chart:30d', ['cached' => true], 900);

        News::create([
            'tenant_id' => $tenant->id,
            'author_id' => $user->id,
            'title' => 'Analytics Test',
            'slug' => 'analytics-test',
            'content' => 'Content',
            'is_published' => false,
        ]);

        $this->assertNull(Cache::get('analytics:metrics'));
        $this->assertNull(Cache::get('analytics:top_tenants'));
        $this->assertNull(Cache::get('analytics:chart:30d'));
    }

    public function test_tenant_creation_invalidates_analytics_cache(): void
    {
        Cache::put('analytics:metrics', ['cached' => true], 900);
        Cache::put('analytics:geo_distribution', ['cached' => true], 900);

        $this->createTenant(['slug' => 'new-tenant', 'domain' => 'new.smartvillage.id']);

        $this->assertNull(Cache::get('analytics:metrics'));
        $this->assertNull(Cache::get('analytics:geo_distribution'));
    }

    public function test_umkm_creation_invalidates_analytics_cache(): void
    {
        $tenant = $this->createTenant();

        Cache::put('analytics:metrics', ['cached' => true], 900);

        Umkm::create([
            'tenant_id' => $tenant->id,
            'name' => 'Analytics UMKM',
            'owner_name' => 'Owner',
            'phone' => '081234567890',
            'category' => 'jasa',
            'is_active' => true,
        ]);

        $this->assertNull(Cache::get('analytics:metrics'));
    }

    public function test_report_creation_invalidates_analytics_cache(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser($tenant);

        Cache::put('analytics:metrics', ['cached' => true], 900);
        Cache::put('analytics:chart:7d', ['cached' => true], 900);

        Report::create([
            'tenant_id' => $tenant->id,
            'reporter_id' => $user->id,
            'title' => 'Analytics Report',
            'description' => 'Description',
            'category' => 'kebersihan',
            'status' => 'pending',
        ]);

        $this->assertNull(Cache::get('analytics:metrics'));
        $this->assertNull(Cache::get('analytics:chart:7d'));
    }
}
