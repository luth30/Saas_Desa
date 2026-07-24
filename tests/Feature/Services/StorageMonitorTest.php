<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\StorageMonitorInterface;
use App\DTOs\StorageUsage;
use App\Models\Tenant;
use App\Services\StorageMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The monitor reads the default disk via the Storage facade. Faking
        // the same disk name ensures every disk() lookup returns the
        // in-memory adapter without leaking onto the real filesystem.
        Storage::fake(config('filesystems.default'));

        // Drop any leftover tenant context so service calls run unscoped.
        app()->forgetInstance('currentTenant');
        Cache::flush();
    }

    private function service(): StorageMonitor
    {
        return app(StorageMonitor::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        static $counter = 0;
        $counter++;

        return Tenant::create(array_merge([
            'name' => "Desa {$counter}",
            'slug' => "desa-{$counter}",
            'domain' => "desa-{$counter}.smartvillage.id",
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
            'features_enabled' => null,
        ], $overrides));
    }

    private function putFile(Tenant $tenant, string $relativePath, int $bytes): void
    {
        $disk = Storage::disk(config('filesystems.default'));
        $disk->put("tenants/{$tenant->id}/{$relativePath}", str_repeat('x', max(1, $bytes)));
    }

    // --- tenantUsage -------------------------------------------------------

    public function test_tenant_usage_sums_all_files_under_tenant_directory(): void
    {
        $tenant = $this->createTenant();

        $this->putFile($tenant, 'reports/1/photo.jpg', 1000);
        $this->putFile($tenant, 'news_images/cover.jpg', 2500);
        $this->putFile($tenant, 'gallery/lebaran/1.jpg', 500);

        $usage = $this->service()->tenantUsage($tenant);

        $this->assertSame(4000, $usage->bytesUsed);
        $this->assertSame(StorageMonitor::QUOTAS['free'], $usage->bytesQuota);
        $this->assertSame(StorageUsage::STATUS_OK, $usage->status);
    }

    public function test_tenant_usage_only_includes_current_tenant_files(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();

        $this->putFile($tenantA, 'reports/1/a.jpg', 100);
        $this->putFile($tenantB, 'reports/1/b.jpg', 999_999);

        $this->assertSame(100, $this->service()->tenantUsage($tenantA)->bytesUsed);
        $this->assertSame(999_999, $this->service()->tenantUsage($tenantB)->bytesUsed);
    }

    public function test_tenant_usage_returns_zero_when_directory_missing(): void
    {
        $tenant = $this->createTenant();

        $usage = $this->service()->tenantUsage($tenant);

        $this->assertSame(0, $usage->bytesUsed);
        $this->assertSame(StorageUsage::STATUS_OK, $usage->status);
    }

    public function test_tenant_usage_caches_result(): void
    {
        $tenant = $this->createTenant();
        $this->putFile($tenant, 'reports/1/a.jpg', 100);

        // Prime cache via first call
        $first = $this->service()->tenantUsage($tenant);
        $this->assertSame(100, $first->bytesUsed);

        $cacheKey = "tenant:{$tenant->id}:storage:used";
        $this->assertSame(100, Cache::get($cacheKey));

        // Add a file outside the service path (cache should still serve old)
        $this->putFile($tenant, 'reports/1/b.jpg', 50);

        $second = $this->service()->tenantUsage($tenant);
        $this->assertSame(100, $second->bytesUsed, 'Second call should hit the cache.');
    }

    // --- quotaForPlan ------------------------------------------------------

    public function test_quota_for_plan_returns_correct_byte_values(): void
    {
        $svc = $this->service();

        $this->assertSame(500 * 1024 * 1024, $svc->quotaForPlan('free'));
        $this->assertSame(5 * 1024 * 1024 * 1024, $svc->quotaForPlan('starter'));
        $this->assertSame(50 * 1024 * 1024 * 1024, $svc->quotaForPlan('enterprise'));
    }

    public function test_quota_for_unknown_plan_falls_back_to_free(): void
    {
        $this->assertSame(
            StorageMonitor::QUOTAS['free'],
            $this->service()->quotaForPlan('mystery-tier')
        );
    }

    // --- canUpload ---------------------------------------------------------

    public function test_can_upload_allows_when_under_quota(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);

        // Use a tiny existing footprint
        $this->putFile($tenant, 'reports/1/a.jpg', 1024);

        $this->assertTrue(
            $this->service()->canUpload($tenant, 1024 * 1024) // 1 MB upload
        );
    }

    public function test_can_upload_blocks_when_over_quota(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);

        // Pre-fill at exactly the quota so any positive upload is blocked.
        $quota = StorageMonitor::QUOTAS['free'];
        Cache::put("tenant:{$tenant->id}:storage:used", $quota, 60);

        $this->assertFalse(
            $this->service()->canUpload($tenant, 1)
        );
    }

    public function test_can_upload_allows_zero_or_negative_bytes(): void
    {
        $tenant = $this->createTenant();

        $this->assertTrue($this->service()->canUpload($tenant, 0));
        $this->assertTrue($this->service()->canUpload($tenant, -10));
    }

    // --- breakdown ---------------------------------------------------------

    public function test_breakdown_groups_by_category_prefix(): void
    {
        $tenant = $this->createTenant();

        $this->putFile($tenant, 'reports/1/a.jpg', 100);
        $this->putFile($tenant, 'reports/2/b.jpg', 50);
        $this->putFile($tenant, 'news_images/cover.jpg', 200);
        $this->putFile($tenant, 'gallery/lebaran/1.jpg', 300);
        $this->putFile($tenant, 'umkm/logo.jpg', 400);
        $this->putFile($tenant, 'branding/logo.png', 500);
        $this->putFile($tenant, 'misc/orphan.txt', 25);

        $breakdown = $this->service()->breakdown($tenant);

        $this->assertSame(150, $breakdown['reports']);
        $this->assertSame(200, $breakdown['news_images']);
        $this->assertSame(300, $breakdown['gallery']);
        $this->assertSame(400, $breakdown['umkm']);
        $this->assertSame(500, $breakdown['branding']);
        $this->assertSame(25, $breakdown['other']);
    }

    public function test_breakdown_returns_zeros_when_directory_missing(): void
    {
        $tenant = $this->createTenant();

        $breakdown = $this->service()->breakdown($tenant);

        foreach (['reports', 'news_images', 'gallery', 'umkm', 'branding', 'other'] as $key) {
            $this->assertArrayHasKey($key, $breakdown);
            $this->assertSame(0, $breakdown[$key]);
        }
    }

    // --- refreshCache ------------------------------------------------------

    public function test_refresh_cache_persists_to_tenant(): void
    {
        $tenant = $this->createTenant();

        $this->putFile($tenant, 'reports/1/a.jpg', 1024);
        $this->putFile($tenant, 'gallery/x.jpg', 1024);

        $usage = $this->service()->refreshCache($tenant);

        $tenant->refresh();

        $this->assertSame(2048, $usage->bytesUsed);
        $this->assertSame(2048, (int) $tenant->storage_used_bytes);
        $this->assertNotNull($tenant->storage_calculated_at);

        // Cache should be primed for subsequent reads.
        $this->assertSame(
            2048,
            Cache::get("tenant:{$tenant->id}:storage:used")
        );
    }

    public function test_refresh_cache_recomputes_after_files_change(): void
    {
        $tenant = $this->createTenant();

        $this->putFile($tenant, 'reports/1/a.jpg', 1000);
        $this->service()->refreshCache($tenant);

        $this->putFile($tenant, 'reports/1/b.jpg', 500);
        $usage = $this->service()->refreshCache($tenant);

        $this->assertSame(1500, $usage->bytesUsed);
        $this->assertSame(1500, (int) $tenant->fresh()->storage_used_bytes);
    }

    // --- status thresholds -------------------------------------------------

    public function test_status_is_warn_at_or_above_eighty_percent(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);
        $quota = StorageMonitor::QUOTAS['free'];

        // Exactly 80% of quota.
        Cache::put(
            "tenant:{$tenant->id}:storage:used",
            (int) ($quota * 0.80),
            60
        );

        $this->assertSame(StorageUsage::STATUS_WARN, $this->service()->tenantUsage($tenant)->status);
    }

    public function test_status_is_exceeded_at_one_hundred_percent(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);
        $quota = StorageMonitor::QUOTAS['free'];

        Cache::put(
            "tenant:{$tenant->id}:storage:used",
            $quota,
            60
        );

        $this->assertSame(StorageUsage::STATUS_EXCEEDED, $this->service()->tenantUsage($tenant)->status);
    }

    public function test_status_is_ok_below_warn_threshold(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);
        $quota = StorageMonitor::QUOTAS['free'];

        Cache::put(
            "tenant:{$tenant->id}:storage:used",
            (int) ($quota * 0.10),
            60
        );

        $this->assertSame(StorageUsage::STATUS_OK, $this->service()->tenantUsage($tenant)->status);
    }

    // --- platformUsage -----------------------------------------------------

    public function test_platform_usage_aggregates_across_tenants(): void
    {
        $tenantA = $this->createTenant(['subscription_plan' => 'free']);
        $tenantB = $this->createTenant(['subscription_plan' => 'starter']);

        $this->putFile($tenantA, 'reports/1/a.jpg', 1_000);
        $this->putFile($tenantB, 'reports/1/b.jpg', 5_000);

        $platform = $this->service()->platformUsage();

        $this->assertSame(6_000, $platform['total_used']);
        $this->assertSame(
            StorageMonitor::QUOTAS['free'] + StorageMonitor::QUOTAS['starter'],
            $platform['total_allocated']
        );

        // Heaviest tenant first.
        $this->assertSame($tenantB->id, $platform['top_tenants'][0]['tenant_id']);
        $this->assertSame(5_000, $platform['top_tenants'][0]['bytes_used']);
    }

    // --- container binding -------------------------------------------------

    public function test_interface_binding_resolves_to_storage_monitor(): void
    {
        $resolved = app(StorageMonitorInterface::class);

        $this->assertInstanceOf(StorageMonitor::class, $resolved);
    }

    // --- canUpload integration with real uploaded file --------------------

    public function test_can_upload_uses_uploaded_file_size(): void
    {
        $tenant = $this->createTenant(['subscription_plan' => 'free']);

        $file = UploadedFile::fake()->create('big.jpg', 1024); // 1 MB

        $this->assertTrue(
            $this->service()->canUpload($tenant, $file->getSize())
        );
    }
}
