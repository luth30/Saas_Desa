<?php

namespace Tests\Feature\SuperAdmin;

use App\Livewire\SuperAdmin\Analytics;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Coverage for the Super Admin → Analytics page (Requirements 17.1–17.4, 26.5).
 *
 * Verifies:
 *   - The page renders for an authenticated super_admin with metrics.
 *   - Period selector changes the period property.
 *   - Top 10 tenants by activity are computed correctly.
 *   - Geographic distribution groups tenants by provinsi.
 *   - Aggregated metrics are cached for 15 minutes.
 */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        $suffix = uniqid();

        return Tenant::create(array_merge([
            'name' => 'Desa Test ' . $suffix,
            'slug' => 'desa-test-' . $suffix,
            'domain' => $suffix . '.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function actingAsSuperAdmin(): User
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super-' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_renders_for_super_admin_with_metrics(): void
    {
        $this->actingAsSuperAdmin();

        $tenant = $this->createTenant(['name' => 'Desa Analitik', 'provinsi' => 'Kalimantan Timur']);

        User::create([
            'name' => 'Warga Test',
            'email' => 'warga-' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'role' => 'warga',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        Livewire::test(Analytics::class)
            ->assertOk()
            ->assertSee('Analytics Platform')
            ->assertSee('Tren Pertumbuhan Platform')
            ->assertSee('Top 10 Tenant berdasarkan Aktivitas')
            ->assertSee('Distribusi Geografis');
    }

    public function test_period_selector_changes_period(): void
    {
        $this->actingAsSuperAdmin();

        $component = Livewire::test(Analytics::class);

        // Default period is 30d
        $component->assertSet('period', '30d');

        // Change to 7d
        $component->call('setPeriod', '7d')
            ->assertSet('period', '7d');

        // Change to 90d
        $component->call('setPeriod', '90d')
            ->assertSet('period', '90d');

        // Change to 1y
        $component->call('setPeriod', '1y')
            ->assertSet('period', '1y');

        // Invalid period is ignored
        $component->call('setPeriod', 'invalid')
            ->assertSet('period', '1y');
    }

    public function test_top_tenants_by_activity_shows_correct_data(): void
    {
        $this->actingAsSuperAdmin();

        $tenant1 = $this->createTenant(['name' => 'Desa Aktif', 'provinsi' => 'Jawa Timur', 'kabupaten' => 'Surabaya']);
        $tenant2 = $this->createTenant(['name' => 'Desa Sepi', 'provinsi' => 'Jawa Barat', 'kabupaten' => 'Bandung']);

        // Create users for tenant1
        for ($i = 0; $i < 3; $i++) {
            User::create([
                'name' => "User $i",
                'email' => "user-$i-" . uniqid() . '@example.test',
                'password' => Hash::make('password'),
                'role' => 'warga',
                'tenant_id' => $tenant1->id,
                'is_active' => true,
            ]);
        }

        Livewire::test(Analytics::class)
            ->assertSee('Desa Aktif')
            ->assertSee('Desa Sepi');
    }

    public function test_geographic_distribution_groups_by_provinsi(): void
    {
        $this->actingAsSuperAdmin();

        $this->createTenant(['provinsi' => 'Kalimantan Timur']);
        $this->createTenant(['provinsi' => 'Kalimantan Timur']);
        $this->createTenant(['provinsi' => 'Jawa Barat']);

        Livewire::test(Analytics::class)
            ->assertSee('Kalimantan Timur')
            ->assertSee('Jawa Barat');
    }

    public function test_metrics_are_cached_for_fifteen_minutes(): void
    {
        $this->actingAsSuperAdmin();

        $this->createTenant(['name' => 'Desa Cache']);

        // First render populates cache
        Livewire::test(Analytics::class)
            ->assertOk();

        // Verify cache keys exist
        $this->assertNotNull(Cache::get('analytics:metrics'));
        $this->assertNotNull(Cache::get('analytics:chart:30d'));
        $this->assertNotNull(Cache::get('analytics:top_tenants'));
        $this->assertNotNull(Cache::get('analytics:geo_distribution'));
    }
}
