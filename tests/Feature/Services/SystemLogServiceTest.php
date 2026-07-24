<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\SystemLogServiceInterface;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class SystemLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): SystemLogService
    {
        return app(SystemLogService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Logging',
            'slug' => 'desa-logging-' . uniqid(),
            'domain' => uniqid('desa-') . '.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Operator',
            'email' => 'op-' . uniqid() . '@example.com',
            'password' => 'secret-password',
            'role' => 'super_admin',
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Insert a SystemLog row with a specific created_at, bypassing the
     * service so we can craft fixtures across arbitrary timestamps.
     */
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

    // --- container binding ------------------------------------------------

    public function test_container_resolves_system_log_service_via_interface(): void
    {
        $this->assertInstanceOf(
            SystemLogService::class,
            app(SystemLogServiceInterface::class)
        );
    }

    // --- record -----------------------------------------------------------

    public function test_record_persists_a_log_entry(): void
    {
        $tenant = $this->createTenant();
        $user = $this->createUser();

        $log = $this->service()->record(
            level: 'warning',
            action: 'auth.login.failed',
            message: 'Invalid credentials',
            context: ['email' => 'attacker@example.com'],
            tenantId: $tenant->id,
            userId: $user->id,
            ipAddress: '203.0.113.5',
        );

        $this->assertInstanceOf(SystemLog::class, $log);
        $this->assertDatabaseHas('system_logs', [
            'id' => $log->id,
            'level' => 'warning',
            'action' => 'auth.login.failed',
            'message' => 'Invalid credentials',
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'ip_address' => '203.0.113.5',
        ]);
        $this->assertSame(['email' => 'attacker@example.com'], $log->fresh()->context);
    }

    // --- query: filters ---------------------------------------------------

    public function test_query_filters_by_level(): void
    {
        $this->makeLog(['level' => 'info', 'action' => 'auth.login.success']);
        $this->makeLog(['level' => 'warning', 'action' => 'auth.login.failed']);
        $this->makeLog(['level' => 'error', 'action' => 'app.exception']);

        $page = $this->service()->query(['level' => 'warning']);

        $this->assertSame(1, $page->total());
        $this->assertSame('warning', $page->items()[0]->level);
    }

    public function test_query_filters_by_tenant(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();

        $this->makeLog(['tenant_id' => $tenantA->id, 'message' => 'tenant A event']);
        $this->makeLog(['tenant_id' => $tenantA->id, 'message' => 'tenant A event 2']);
        $this->makeLog(['tenant_id' => $tenantB->id, 'message' => 'tenant B event']);

        $page = $this->service()->query(['tenant_id' => $tenantA->id]);

        $this->assertSame(2, $page->total());
        foreach ($page->items() as $log) {
            $this->assertSame($tenantA->id, $log->tenant_id);
        }
    }

    public function test_query_filters_by_user(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();

        $this->makeLog(['user_id' => $userA->id]);
        $this->makeLog(['user_id' => $userB->id]);
        $this->makeLog(['user_id' => $userB->id]);

        $page = $this->service()->query(['user_id' => $userB->id]);

        $this->assertSame(2, $page->total());
        foreach ($page->items() as $log) {
            $this->assertSame($userB->id, $log->user_id);
        }
    }

    public function test_query_filters_by_date_range(): void
    {
        $this->makeLog(['created_at' => Carbon::parse('2025-01-01 10:00:00'), 'message' => 'old']);
        $this->makeLog(['created_at' => Carbon::parse('2025-06-15 10:00:00'), 'message' => 'mid']);
        $this->makeLog(['created_at' => Carbon::parse('2025-12-31 10:00:00'), 'message' => 'recent']);

        $page = $this->service()->query([
            'from' => '2025-06-01 00:00:00',
            'to' => '2025-11-30 23:59:59',
        ]);

        $this->assertSame(1, $page->total());
        $this->assertSame('mid', $page->items()[0]->message);
    }

    public function test_query_filters_by_search_against_message_and_action(): void
    {
        $this->makeLog(['action' => 'auth.login.success', 'message' => 'User logged in']);
        $this->makeLog(['action' => 'broadcast.sent', 'message' => 'Pengumuman dikirim']);
        $this->makeLog(['action' => 'tenant.created', 'message' => 'Tenant baru terdaftar']);

        $byMessage = $this->service()->query(['search' => 'Pengumuman']);
        $this->assertSame(1, $byMessage->total());
        $this->assertSame('broadcast.sent', $byMessage->items()[0]->action);

        $byAction = $this->service()->query(['search' => 'tenant.created']);
        $this->assertSame(1, $byAction->total());
        $this->assertSame('Tenant baru terdaftar', $byAction->items()[0]->message);
    }

    // --- query: ordering & pagination ------------------------------------

    public function test_query_orders_by_created_at_descending_by_default(): void
    {
        $oldest = $this->makeLog(['created_at' => Carbon::parse('2025-01-01 00:00:00'), 'message' => 'oldest']);
        $middle = $this->makeLog(['created_at' => Carbon::parse('2025-06-01 00:00:00'), 'message' => 'middle']);
        $newest = $this->makeLog(['created_at' => Carbon::parse('2025-12-01 00:00:00'), 'message' => 'newest']);

        $page = $this->service()->query();

        $this->assertSame(3, $page->total());
        $items = $page->items();
        $this->assertSame($newest->id, $items[0]->id);
        $this->assertSame($middle->id, $items[1]->id);
        $this->assertSame($oldest->id, $items[2]->id);
    }

    public function test_query_uses_default_per_page_of_twenty(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->makeLog([
                'created_at' => Carbon::now()->subMinutes($i),
                'message' => "Event {$i}",
            ]);
        }

        $page = $this->service()->query();

        $this->assertSame(20, $page->perPage());
        $this->assertSame(30, $page->total());
        $this->assertCount(20, $page->items());
    }

    // --- export -----------------------------------------------------------

    public function test_export_returns_streamed_csv_response(): void
    {
        $this->makeLog([
            'level' => 'warning',
            'action' => 'auth.login.failed',
            'message' => 'bad password',
            'ip_address' => '198.51.100.1',
            'created_at' => Carbon::parse('2025-03-15 12:30:45'),
        ]);
        $this->makeLog([
            'level' => 'info',
            'action' => 'tenant.created',
            'message' => 'tenant Sukamaju onboarded',
            'ip_address' => '198.51.100.2',
            'created_at' => Carbon::parse('2025-03-16 09:00:00'),
        ]);

        $response = $this->service()->export();

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.csv', $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        // Strip BOM for assertion clarity.
        $bom = "\xEF\xBB\xBF";
        if (str_starts_with($body, $bom)) {
            $body = substr($body, strlen($bom));
        }

        $lines = array_values(array_filter(explode("\n", trim($body)), 'strlen'));
        $this->assertNotEmpty($lines);

        $header = str_getcsv($lines[0]);
        $this->assertSame(SystemLogService::EXPORT_HEADERS, $header);

        $rowsCount = count($lines) - 1;
        $this->assertSame(2, $rowsCount);

        $this->assertStringContainsString('auth.login.failed', $body);
        $this->assertStringContainsString('tenant.created', $body);
        $this->assertStringContainsString('198.51.100.1', $body);
    }

    // --- purgeOlderThan ---------------------------------------------------

    public function test_purge_older_than_deletes_old_entries_and_keeps_recent(): void
    {
        // 100 days old: should be removed when purging entries older than 90 days.
        $oldA = $this->makeLog([
            'created_at' => Carbon::now()->subDays(100),
            'message' => 'old A',
        ]);
        $oldB = $this->makeLog([
            'created_at' => Carbon::now()->subDays(91),
            'message' => 'old B',
        ]);
        // 89 days: just within the retention window, must be kept.
        $recentA = $this->makeLog([
            'created_at' => Carbon::now()->subDays(89),
            'message' => 'recent A',
        ]);
        $recentB = $this->makeLog([
            'created_at' => Carbon::now()->subDays(1),
            'message' => 'recent B',
        ]);

        $deleted = $this->service()->purgeOlderThan(90);

        $this->assertSame(2, $deleted);
        $this->assertDatabaseMissing('system_logs', ['id' => $oldA->id]);
        $this->assertDatabaseMissing('system_logs', ['id' => $oldB->id]);
        $this->assertDatabaseHas('system_logs', ['id' => $recentA->id]);
        $this->assertDatabaseHas('system_logs', ['id' => $recentB->id]);
    }

    public function test_purge_older_than_rejects_negative_days(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->purgeOlderThan(-1);
    }
}
