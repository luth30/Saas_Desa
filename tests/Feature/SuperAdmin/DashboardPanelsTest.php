<?php

namespace Tests\Feature\SuperAdmin;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Livewire\SuperAdmin\Dashboard;
use App\Models\Broadcast;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature tests for the Dashboard charts and panels (Requirements 13.3–13.7).
 *
 * Validates:
 * - "Pertumbuhan & Traffic" line chart panel with period toggle (13.3)
 * - "Kesehatan Sistem" panel with CPU/Memory/I/O and status badges (13.4)
 * - "Siaran Cepat" panel with textarea and broadcast submission (13.5)
 * - "Tenant Terbaru" table with recent tenants and "Lihat Semua" link (13.6)
 * - "Umpan Aktivitas" feed with last 10 events and relative timestamps (13.7)
 */
class DashboardPanelsTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(array $overrides = []): Tenant
    {
        static $counter = 0;
        $counter++;

        return Tenant::create(array_merge([
            'name' => "Desa Panel Test {$counter}",
            'slug' => "desa-panel-test-{$counter}",
            'domain' => "desa-panel-test-{$counter}.smartvillage.id",
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'admin' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
    }

    // -----------------------------------------------------------------
    // Requirement 13.3: "Pertumbuhan & Traffic" line chart panel
    // -----------------------------------------------------------------

    public function test_growth_chart_panel_is_rendered(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertOk();
        $response->assertSee('Pertumbuhan', false);
        $response->assertSee('Traffic', false);
        $response->assertSee('data-testid="growth-chart-panel"', false);
    }

    public function test_growth_chart_has_period_toggle_buttons(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Minggu', false);
        $response->assertSee('Bulan', false);
        $response->assertSee('Tahun', false);
        $response->assertSee('data-testid="growth-period-toggle"', false);
    }

    public function test_growth_chart_default_period_is_bulan(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->assertSet('period', Dashboard::PERIOD_BULAN);
    }

    public function test_set_period_changes_chart_period(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->call('setPeriod', 'minggu')
            ->assertSet('period', Dashboard::PERIOD_MINGGU)
            ->call('setPeriod', 'tahun')
            ->assertSet('period', Dashboard::PERIOD_TAHUN);
    }

    public function test_set_period_ignores_invalid_values(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->call('setPeriod', 'invalid_period')
            ->assertSet('period', Dashboard::PERIOD_BULAN);
    }

    public function test_growth_data_returns_labels_and_series(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $growth = $component->viewData('growth');

        $this->assertArrayHasKey('labels', $growth);
        $this->assertArrayHasKey('growth', $growth);
        $this->assertArrayHasKey('traffic', $growth);
        $this->assertArrayHasKey('period', $growth);
        $this->assertCount(count($growth['labels']), $growth['growth']);
        $this->assertCount(count($growth['labels']), $growth['traffic']);
    }

    public function test_growth_data_minggu_returns_7_buckets(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->call('setPeriod', 'minggu');

        $growth = $component->viewData('growth');

        $this->assertEquals('minggu', $growth['period']);
        $this->assertCount(7, $growth['labels']);
        $this->assertCount(7, $growth['growth']);
        $this->assertCount(7, $growth['traffic']);
    }

    public function test_growth_data_bulan_returns_4_buckets(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $growth = $component->viewData('growth');

        $this->assertEquals('bulan', $growth['period']);
        $this->assertCount(4, $growth['labels']);
    }

    public function test_growth_data_tahun_returns_12_buckets(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->call('setPeriod', 'tahun');

        $growth = $component->viewData('growth');

        $this->assertEquals('tahun', $growth['period']);
        $this->assertCount(12, $growth['labels']);
    }

    public function test_chart_js_cdn_is_loaded(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('chart.js', false);
    }

    // -----------------------------------------------------------------
    // Requirement 13.4: "Kesehatan Sistem" panel
    // -----------------------------------------------------------------

    public function test_system_health_panel_is_rendered(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Kesehatan Sistem', false);
        $response->assertSee('data-testid="system-health-panel"', false);
    }

    public function test_system_health_shows_cpu_memory_io_metrics(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('CPU Core', false);
        $response->assertSee('Memory (RAM)', false);
        $response->assertSee('I/O Network', false);
    }

    public function test_system_health_has_overall_status_badge(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('data-testid="system-health-overall-badge"', false);
    }

    public function test_system_health_returns_valid_structure(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $health = $component->viewData('systemHealth');

        $this->assertArrayHasKey('overall', $health);
        $this->assertArrayHasKey('cpu', $health);
        $this->assertArrayHasKey('memory', $health);
        $this->assertArrayHasKey('io', $health);

        $this->assertContains($health['overall']['status'], ['normal', 'warning', 'critical']);
        $this->assertContains($health['overall']['label'], ['NORMAL', 'WARNING', 'CRITICAL']);

        foreach (['cpu', 'memory', 'io'] as $metric) {
            $this->assertArrayHasKey('percent', $health[$metric]);
            $this->assertArrayHasKey('status', $health[$metric]);
            $this->assertArrayHasKey('display', $health[$metric]);
            $this->assertArrayHasKey('icon', $health[$metric]);
            $this->assertArrayHasKey('label', $health[$metric]);
            $this->assertArrayHasKey('color', $health[$metric]);
            $this->assertGreaterThanOrEqual(0, $health[$metric]['percent']);
            $this->assertLessThanOrEqual(100, $health[$metric]['percent']);
            $this->assertContains($health[$metric]['status'], ['normal', 'warning', 'critical']);
        }
    }

    // -----------------------------------------------------------------
    // Requirement 13.5: "Siaran Cepat" panel
    // -----------------------------------------------------------------

    public function test_quick_broadcast_panel_is_rendered(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Siaran Cepat', false);
        $response->assertSee('data-testid="quick-broadcast-panel"', false);
        $response->assertSee('Kirim Broadcast', false);
        $response->assertSee('data-testid="quick-broadcast-textarea"', false);
    }

    public function test_quick_broadcast_validates_empty_content(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->set('broadcastContent', '')
            ->call('quickBroadcast')
            ->assertHasErrors(['broadcastContent' => 'required']);
    }

    public function test_quick_broadcast_validates_minimum_length(): void
    {
        $superAdmin = $this->createSuperAdmin();

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->set('broadcastContent', 'Hi')
            ->call('quickBroadcast')
            ->assertHasErrors(['broadcastContent' => 'min']);
    }

    public function test_quick_broadcast_sends_successfully(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin);

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->set('broadcastContent', 'Pengumuman penting untuk semua desa.')
            ->call('quickBroadcast')
            ->assertHasNoErrors()
            ->assertSet('broadcastContent', '');

        // Verify a broadcast was created in the database
        $this->assertDatabaseHas('broadcasts', [
            'target_type' => 'all',
            'sender_id' => $superAdmin->id,
        ]);
    }

    public function test_quick_broadcast_resets_form_after_success(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin);

        Livewire::actingAs($superAdmin)
            ->test(Dashboard::class)
            ->set('broadcastContent', 'Pengumuman test reset form setelah kirim.')
            ->call('quickBroadcast')
            ->assertSet('broadcastContent', '')
            ->assertSet('broadcastTitle', '');
    }

    // -----------------------------------------------------------------
    // Requirement 13.6: "Tenant Terbaru" table
    // -----------------------------------------------------------------

    public function test_recent_tenants_panel_is_rendered(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Tenant Terbaru', false);
        $response->assertSee('data-testid="recent-tenants-panel"', false);
        $response->assertSee('Lihat Semua', false);
    }

    public function test_recent_tenants_shows_up_to_5_tenants(): void
    {
        // Create 7 tenants — only the 5 most recent should appear
        for ($i = 1; $i <= 7; $i++) {
            $this->createTenant(['name' => "Desa Urutan {$i}"]);
        }

        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $recentTenants = $component->viewData('recentTenants');

        $this->assertCount(5, $recentTenants);
    }

    public function test_recent_tenants_ordered_by_created_at_desc(): void
    {
        $oldest = $this->createTenant(['name' => 'Desa Lama']);
        $newest = $this->createTenant(['name' => 'Desa Baru']);

        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $recentTenants = $component->viewData('recentTenants');

        $this->assertEquals('Desa Baru', $recentTenants->first()->name);
    }

    public function test_recent_tenants_shows_status_badges(): void
    {
        $this->createTenant(['name' => 'Desa Aktif', 'is_active' => true]);
        $this->createTenant(['name' => 'Desa Nonaktif', 'is_active' => false]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Aktif', false);
        $response->assertSee('Nonaktif', false);
    }

    public function test_recent_tenants_has_lihat_semua_link(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('data-testid="recent-tenants-see-all"', false);
    }

    // -----------------------------------------------------------------
    // Requirement 13.7: "Umpan Aktivitas" feed
    // -----------------------------------------------------------------

    public function test_activity_feed_panel_is_rendered(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Umpan Aktivitas', false);
        $response->assertSee('data-testid="activity-feed-panel"', false);
    }

    public function test_activity_feed_shows_last_10_events(): void
    {
        // Create 12 system log entries — only the 10 most recent should appear
        for ($i = 1; $i <= 12; $i++) {
            SystemLog::create([
                'level' => 'info',
                'action' => "test_action_{$i}",
                'message' => "Test event {$i}",
                'created_at' => now()->subMinutes(12 - $i),
            ]);
        }

        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $activity = $component->viewData('activity');

        $this->assertCount(10, $activity);
    }

    public function test_activity_feed_ordered_by_created_at_desc(): void
    {
        SystemLog::create([
            'level' => 'info',
            'action' => 'old_event',
            'message' => 'Old event',
            'created_at' => now()->subHour(),
        ]);
        SystemLog::create([
            'level' => 'warning',
            'action' => 'new_event',
            'message' => 'New event',
            'created_at' => now(),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $component = Livewire::actingAs($superAdmin)->test(Dashboard::class);

        $activity = $component->viewData('activity');

        $this->assertEquals('new_event', $activity->first()->action);
    }

    public function test_activity_feed_shows_relative_timestamps(): void
    {
        SystemLog::create([
            'level' => 'info',
            'action' => 'tenant_created',
            'message' => 'Tenant baru didaftarkan',
            'created_at' => now()->subMinutes(5),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        // The view uses diffForHumans() which produces relative time strings
        $response->assertSee('data-testid="activity-feed-item"', false);
    }

    public function test_activity_feed_shows_empty_state_when_no_events(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertSee('Belum ada aktivitas tercatat', false);
    }

    public function test_activity_feed_displays_event_levels_with_colored_dots(): void
    {
        SystemLog::create([
            'level' => 'critical',
            'action' => 'system_error',
            'message' => 'Critical system error',
            'created_at' => now(),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        // The view renders colored dots based on log level
        $response->assertSee('bg-rose-500', false);
    }
}
