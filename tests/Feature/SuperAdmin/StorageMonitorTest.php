<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\StorageMonitor;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\StorageMonitor as StorageMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature coverage for the Super Admin → "Monitoring Storage" page
 * (task 10.9 / Requirements 20.1, 20.4, 20.6).
 *
 * The page is backed by:
 *   - StorageMonitorInterface::platformUsage()  → top tenants list, totals
 *   - StorageMonitorInterface::breakdown()      → per-tenant categories
 *
 * These tests prime the per-tenant usage cache directly so we can drive
 * the UI through every state (ok / warn / exceeded) without writing real
 * files for every fixture, while still exercising the fake disk for the
 * breakdown view.
 */
class StorageMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The service reads files from the default disk; faking the same
        // disk name keeps writes in-memory and isolates tests from each
        // other.
        Storage::fake(config('filesystems.default'));

        // Drop any stray tenant context the test suite might have left.
        app()->forgetInstance('currentTenant');
        Cache::flush();
    }

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'super-'.uniqid().'@desaetam.id',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        static $counter = 0;
        $counter++;

        return Tenant::create(array_merge([
            'name' => "Desa Test {$counter}",
            'slug' => "desa-test-{$counter}",
            'domain' => "desa-test-{$counter}.smartvillage.id",
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    /**
     * Prime the per-tenant usage cache so `platformUsage()` reports the
     * given byte count without scanning the filesystem.
     */
    private function primeUsage(Tenant $tenant, int $bytes): void
    {
        Cache::put(
            "tenant:{$tenant->id}:storage:used",
            $bytes,
            StorageMonitorService::USAGE_CACHE_TTL,
        );
    }

    public function test_renders_for_super_admin(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin/storage');

        $response->assertOk();
        $response->assertSee('Monitoring Storage');
        $response->assertSee('Total Storage Terpakai', false);
        $response->assertSee('Total Kuota Dialokasikan', false);
        $response->assertSee('Persentase Pemakaian', false);
    }

    public function test_route_redirects_non_super_admin_users_to_login(): void
    {
        $tenant = $this->createTenant();

        $admin = User::create([
            'name' => 'Admin Desa',
            'email' => 'admin-'.uniqid().'@desa.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        // Per Requirement 12.2 the console must not leak its existence —
        // a redirect to the super admin login (not 403) is correct.
        $this->actingAs($admin)
            ->get('/super-admin/storage')
            ->assertRedirect('/super-admin/login');
    }

    public function test_top_tenants_are_ordered_by_bytes_used_desc(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $low = $this->createTenant(['name' => 'Desa Low', 'subscription_plan' => 'free']);
        $high = $this->createTenant(['name' => 'Desa High', 'subscription_plan' => 'free']);
        $mid = $this->createTenant(['name' => 'Desa Mid', 'subscription_plan' => 'free']);

        $this->primeUsage($low, 1_000);
        $this->primeUsage($high, 100_000);
        $this->primeUsage($mid, 10_000);

        $component = Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            ->assertOk();

        // The view payload `topTenants` must come back in
        // bytes_used DESC order. We pull it off the view data so the
        // assertion is independent of HTML layout decisions.
        $top = $component->viewData('topTenants');

        $this->assertIsArray($top);
        $this->assertCount(3, $top);
        $this->assertSame($high->id, $top[0]['tenant_id']);
        $this->assertSame($mid->id,  $top[1]['tenant_id']);
        $this->assertSame($low->id,  $top[2]['tenant_id']);
    }

    public function test_warning_indicators_appear_for_tenants_above_eighty_percent(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $quota = StorageMonitorService::QUOTAS['free'];

        // 85% of quota → warn
        $warnTenant = $this->createTenant(['name' => 'Desa Warn']);
        $this->primeUsage($warnTenant, (int) ($quota * 0.85));

        // 110% of quota → exceeded
        $exceededTenant = $this->createTenant(['name' => 'Desa Exceeded']);
        $this->primeUsage($exceededTenant, (int) ($quota * 1.10));

        // 30% of quota → ok (no warning)
        $okTenant = $this->createTenant(['name' => 'Desa Aman']);
        $this->primeUsage($okTenant, (int) ($quota * 0.30));

        Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            ->assertSee('Desa Warn')
            ->assertSee('Warning ≥ 80%')
            ->assertSee('Desa Exceeded')
            ->assertSee('Quota Exceeded')
            ->assertSee('Desa Aman')
            ->assertSee('Aman');
    }

    public function test_view_breakdown_returns_six_categories_with_correct_byte_totals(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $tenant = $this->createTenant(['name' => 'Desa Detail']);

        // Lay out files across every documented category plus the
        // "other" bucket (Requirement 20.6).
        $disk = Storage::disk(config('filesystems.default'));
        $disk->put("tenants/{$tenant->id}/reports/1/photo.jpg",        str_repeat('a', 100));
        $disk->put("tenants/{$tenant->id}/news_images/cover.jpg",      str_repeat('a', 200));
        $disk->put("tenants/{$tenant->id}/gallery/lebaran/1.jpg",      str_repeat('a', 300));
        $disk->put("tenants/{$tenant->id}/umkm/owner/logo.png",        str_repeat('a', 400));
        $disk->put("tenants/{$tenant->id}/branding/logo.svg",          str_repeat('a', 500));
        $disk->put("tenants/{$tenant->id}/misc/temp/note.txt",         str_repeat('a', 600));

        $component = Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            ->call('viewBreakdown', $tenant->id)
            ->assertSet('expandedTenantId', $tenant->id);

        $this->assertSame(
            [
                'reports' => 100,
                'news_images' => 200,
                'gallery' => 300,
                'umkm' => 400,
                'branding' => 500,
                'other' => 600,
            ],
            $component->get('breakdown'),
        );
    }

    public function test_view_breakdown_renders_modal_with_tenant_name_and_categories(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $tenant = $this->createTenant(['name' => 'Desa Detail Render']);

        $disk = Storage::disk(config('filesystems.default'));
        $disk->put("tenants/{$tenant->id}/reports/1/photo.jpg", str_repeat('x', 1024));

        Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            ->call('viewBreakdown', $tenant->id)
            ->assertSee('Desa Detail Render')
            // Each documented category label must be rendered in the modal.
            ->assertSee('Laporan Warga')
            ->assertSee('Gambar Berita')
            ->assertSee('Galeri')
            ->assertSee('UMKM')
            ->assertSee('Branding')
            ->assertSee('Lainnya');
    }

    public function test_close_breakdown_resets_state(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $tenant = $this->createTenant();

        Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            ->call('viewBreakdown', $tenant->id)
            ->assertSet('expandedTenantId', $tenant->id)
            ->call('closeBreakdown')
            ->assertSet('expandedTenantId', null)
            ->assertSet('breakdown', []);
    }

    public function test_view_breakdown_silently_ignores_unknown_tenant_ids(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class)
            // 99999 → no Tenant matches; the call should be a safe no-op.
            ->call('viewBreakdown', 99999)
            ->assertSet('expandedTenantId', null)
            ->assertSet('breakdown', []);
    }

    public function test_platform_totals_aggregate_across_tenants(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $a = $this->createTenant(['subscription_plan' => 'free']);
        $b = $this->createTenant(['subscription_plan' => 'starter']);

        $this->primeUsage($a, 5_000);
        $this->primeUsage($b, 10_000);

        $component = Livewire::actingAs($superAdmin)
            ->test(StorageMonitor::class);

        $this->assertSame(15_000, $component->viewData('totalUsed'));

        $expectedAllocated =
            StorageMonitorService::QUOTAS['free'] +
            StorageMonitorService::QUOTAS['starter'];

        $this->assertSame($expectedAllocated, $component->viewData('totalAllocated'));
    }
}
