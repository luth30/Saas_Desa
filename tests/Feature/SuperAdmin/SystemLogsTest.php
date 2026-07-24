<?php

namespace Tests\Feature\SuperAdmin;

use App\Contracts\Services\SystemLogServiceInterface;
use App\Livewire\SuperAdmin\SystemLogs;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/**
 * Integration coverage for Task 10.11 — Super Admin Log Sistem
 * (Requirements 22.1, 22.3, 22.4, 22.6).
 *
 * Validates the paginated, filterable system log view at
 * `/super-admin/logs`:
 *
 *   - Renders the table for super_admin
 *   - Filter by level narrows the result set
 *   - Filter by tenant narrows the result set
 *   - Search matches message OR action substring
 *   - Detail panel exposes the full payload when a row is opened
 *   - Export streams a CSV containing the filtered rows
 */
class SystemLogsTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Platform Operator',
            'email' => 'ops-'.uniqid().'@desaetam.id',
            'password' => Hash::make('platform-secret'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-'.Str::lower(Str::random(8)),
            'domain' => 'desa-'.Str::lower(Str::random(8)).'.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function makeLog(array $overrides = []): SystemLog
    {
        return SystemLog::create(array_merge([
            'level' => 'info',
            'tenant_id' => null,
            'user_id' => null,
            'action' => 'auth.login.success',
            'message' => 'User logged in',
            'context' => [],
            'ip_address' => '127.0.0.1',
            'created_at' => Carbon::now(),
        ], $overrides));
    }

    // --- Rendering -------------------------------------------------------

    public function test_system_logs_page_renders_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();

        $this->makeLog([
            'level' => 'info',
            'action' => 'tenant.created',
            'message' => 'Desa Pertama created by super admin',
        ]);

        $this->actingAs($admin)
            ->get(route('super-admin.logs'))
            ->assertOk()
            ->assertSee('Log Sistem')
            ->assertSee('tenant.created')
            ->assertSee('Desa Pertama created by super admin');
    }

    // --- Filters ---------------------------------------------------------

    public function test_level_filter_narrows_results_to_matching_level(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $this->makeLog([
            'level' => 'warning',
            'action' => 'auth.login.failed',
            'message' => 'WARN-MARKER login failed',
        ]);

        $this->makeLog([
            'level' => 'info',
            'action' => 'auth.login.success',
            'message' => 'INFO-MARKER login success',
        ]);

        Livewire::test(SystemLogs::class)
            ->set('level', 'warning')
            ->assertSee('WARN-MARKER')
            ->assertDontSee('INFO-MARKER');
    }

    public function test_tenant_filter_narrows_results_to_matching_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenantA = $this->createTenant(['name' => 'Desa A']);
        $tenantB = $this->createTenant(['name' => 'Desa B']);

        $this->makeLog([
            'tenant_id' => $tenantA->id,
            'action' => 'tenant.updated',
            'message' => 'TENANT-A-MARKER updated branding',
        ]);

        $this->makeLog([
            'tenant_id' => $tenantB->id,
            'action' => 'tenant.updated',
            'message' => 'TENANT-B-MARKER updated branding',
        ]);

        Livewire::test(SystemLogs::class)
            ->set('tenantId', (string) $tenantA->id)
            ->assertSee('TENANT-A-MARKER')
            ->assertDontSee('TENANT-B-MARKER');
    }

    public function test_platform_filter_returns_only_logs_without_tenant(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $this->makeLog([
            'tenant_id' => null,
            'action' => 'system.boot',
            'message' => 'PLATFORM-MARKER scheduler started',
        ]);

        $this->makeLog([
            'tenant_id' => $tenant->id,
            'action' => 'tenant.updated',
            'message' => 'TENANT-MARKER branding changed',
        ]);

        Livewire::test(SystemLogs::class)
            ->set('tenantId', 'platform')
            ->assertSee('PLATFORM-MARKER')
            ->assertDontSee('TENANT-MARKER');
    }

    public function test_search_matches_message_or_action(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $this->makeLog([
            'action' => 'broadcast.sent',
            'message' => 'Broadcast SUKAMAJU-NEEDLE delivered to 12 tenants',
        ]);

        $this->makeLog([
            'action' => 'auth.logout',
            'message' => 'User logged out cleanly',
        ]);

        // Match on message substring
        Livewire::test(SystemLogs::class)
            ->set('search', 'SUKAMAJU-NEEDLE')
            ->assertSee('SUKAMAJU-NEEDLE')
            ->assertDontSee('logged out cleanly');

        // Match on action substring
        Livewire::test(SystemLogs::class)
            ->set('search', 'auth.logout')
            ->assertSee('logged out cleanly')
            ->assertDontSee('SUKAMAJU-NEEDLE');
    }

    public function test_reset_filters_clears_every_filter(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        Livewire::test(SystemLogs::class)
            ->set('level', 'warning')
            ->set('tenantId', (string) $tenant->id)
            ->set('search', 'needle')
            ->set('userId', '5')
            ->set('fromDate', '2024-01-01')
            ->set('toDate', '2024-12-31')
            ->call('resetFilters')
            ->assertSet('level', '')
            ->assertSet('tenantId', '')
            ->assertSet('search', '')
            ->assertSet('userId', '')
            ->assertSet('fromDate', '')
            ->assertSet('toDate', '');
    }

    // --- Detail panel ----------------------------------------------------

    public function test_view_detail_loads_selected_log_payload(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $log = $this->makeLog([
            'level' => 'error',
            'action' => 'exception.thrown',
            'message' => 'DETAIL-MARKER something blew up',
            'context' => [
                'exception' => 'RuntimeException',
                'file' => '/app/Foo.php',
                'line' => 42,
            ],
        ]);

        Livewire::test(SystemLogs::class)
            ->call('viewDetail', $log->id)
            ->assertSet('selectedLogId', $log->id)
            ->assertSee('DETAIL-MARKER something blew up')
            // The pretty-printed JSON payload appears in the panel.
            ->assertSee('RuntimeException')
            ->assertSee('/app/Foo.php');
    }

    public function test_close_detail_resets_selection(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $log = $this->makeLog();

        Livewire::test(SystemLogs::class)
            ->call('viewDetail', $log->id)
            ->assertSet('selectedLogId', $log->id)
            ->call('closeDetail')
            ->assertSet('selectedLogId', null);
    }

    // --- Export ----------------------------------------------------------

    public function test_export_returns_streamed_csv_response(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenant = $this->createTenant();

        $this->makeLog([
            'level' => 'info',
            'tenant_id' => $tenant->id,
            'action' => 'tenant.created',
            'message' => 'EXPORT-NEEDLE included in csv',
            'ip_address' => '203.0.113.5',
        ]);

        // Invoke the export action directly so we can capture the
        // returned StreamedResponse — Livewire 3's testing harness
        // wraps action returns in a JsonResponse, hiding the actual
        // value.
        $component = new SystemLogs();
        $response = $component->export(app(SystemLogServiceInterface::class));

        $this->assertInstanceOf(StreamedResponse::class, $response);

        $this->assertSame(
            'text/csv; charset=UTF-8',
            $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString(
            'attachment;',
            (string) $response->headers->get('Content-Disposition'),
        );

        // Capture the streamed body so we can assert the row appears.
        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        $this->assertStringContainsString('id,level,tenant_id', $body);
        $this->assertStringContainsString('EXPORT-NEEDLE included in csv', $body);
        $this->assertStringContainsString('tenant.created', $body);
    }

    public function test_export_respects_active_filters(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $this->makeLog([
            'level' => 'warning',
            'action' => 'auth.login.failed',
            'message' => 'FILTERED-IN warning row',
        ]);

        $this->makeLog([
            'level' => 'info',
            'action' => 'auth.login.success',
            'message' => 'FILTERED-OUT info row',
        ]);

        $component = new SystemLogs();
        $component->level = 'warning';
        $response = $component->export(app(SystemLogServiceInterface::class));

        $this->assertInstanceOf(StreamedResponse::class, $response);

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        $this->assertStringContainsString('FILTERED-IN warning row', $body);
        $this->assertStringNotContainsString('FILTERED-OUT info row', $body);
    }
}
