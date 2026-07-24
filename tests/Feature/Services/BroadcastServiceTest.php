<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Jobs\SendBroadcastJob;
use App\Models\Broadcast;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BroadcastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BroadcastServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BroadcastService
    {
        return app(BroadcastService::class);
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
            'features_enabled' => null,
            'provinsi' => 'Kalimantan Timur',
            'kabupaten' => 'Kutai Kartanegara',
        ], $overrides));
    }

    private function createSuperAdmin(): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => "Super Admin {$counter}",
            'email' => "superadmin{$counter}@smartvillage.id",
            'password' => Hash::make('secret123'),
            'tenant_id' => null,
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    // --- container binding ------------------------------------------------

    public function test_broadcast_service_interface_resolves_to_broadcast_service(): void
    {
        $resolved = app(BroadcastServiceInterface::class);

        $this->assertInstanceOf(BroadcastService::class, $resolved);
    }

    // --- compose ----------------------------------------------------------

    public function test_compose_creates_draft_broadcast_with_zero_counters(): void
    {
        $sender = $this->createSuperAdmin();

        $broadcast = $this->service()->compose([
            'title' => 'Pemeliharaan Server',
            'content' => 'Server akan dipelihara hari Sabtu pukul 02:00 WIB.',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);

        $this->assertSame('draft', $broadcast->status);
        $this->assertSame($sender->id, $broadcast->sender_id);
        $this->assertSame(0, $broadcast->reach_count);
        $this->assertSame(0, $broadcast->read_count);
        $this->assertNull($broadcast->scheduled_at);
        $this->assertNull($broadcast->sent_at);
        $this->assertDatabaseHas('broadcasts', [
            'id' => $broadcast->id,
            'status' => 'draft',
            'target_type' => BroadcastService::TARGET_ALL,
        ]);
    }

    public function test_compose_falls_back_to_authenticated_user_when_sender_id_missing(): void
    {
        $sender = $this->createSuperAdmin();
        $this->actingAs($sender);

        $broadcast = $this->service()->compose([
            'title' => 'Pengumuman',
            'content' => 'Isi.',
            'target_type' => BroadcastService::TARGET_ALL,
        ]);

        $this->assertSame($sender->id, $broadcast->sender_id);
    }

    public function test_compose_rejects_unknown_target_type(): void
    {
        $sender = $this->createSuperAdmin();

        $this->expectException(\InvalidArgumentException::class);

        $this->service()->compose([
            'title' => 'Tidak valid',
            'content' => 'x',
            'target_type' => 'galaxy',
            'sender_id' => $sender->id,
        ]);
    }

    public function test_compose_persists_target_filter_for_regional(): void
    {
        $sender = $this->createSuperAdmin();

        $broadcast = $this->service()->compose([
            'title' => 'Untuk Kaltim',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_REGIONAL,
            'target_filter' => ['provinsi' => 'Kalimantan Timur'],
            'sender_id' => $sender->id,
        ]);

        $this->assertSame(
            ['provinsi' => 'Kalimantan Timur'],
            $broadcast->fresh()->target_filter
        );
    }

    // --- sendNow ----------------------------------------------------------

    public function test_send_now_dispatches_job_and_marks_broadcast_queued(): void
    {
        Queue::fake();

        $sender = $this->createSuperAdmin();
        $broadcast = $this->service()->compose([
            'title' => 'Kirim Sekarang',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);

        $this->service()->sendNow($broadcast);

        Queue::assertPushed(SendBroadcastJob::class, function (SendBroadcastJob $job) use ($broadcast) {
            return $job->broadcast->id === $broadcast->id;
        });

        $broadcast->refresh();
        $this->assertSame('queued', $broadcast->status);
        $this->assertNull($broadcast->scheduled_at);
    }

    public function test_send_now_clears_previously_scheduled_timestamp(): void
    {
        Queue::fake();

        $sender = $this->createSuperAdmin();
        $broadcast = $this->service()->compose([
            'title' => 'Akan Dijadwalkan Lalu Dibatalkan',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $this->service()->schedule($broadcast, Carbon::now()->addHour());
        $this->assertNotNull($broadcast->fresh()->scheduled_at);

        $this->service()->sendNow($broadcast);

        $broadcast->refresh();
        $this->assertSame('queued', $broadcast->status);
        $this->assertNull($broadcast->scheduled_at);
    }

    // --- schedule ---------------------------------------------------------

    public function test_schedule_sets_status_and_scheduled_at(): void
    {
        $sender = $this->createSuperAdmin();
        $broadcast = $this->service()->compose([
            'title' => 'Terjadwal',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);

        $when = Carbon::create(2026, 1, 15, 9, 0, 0);
        $this->service()->schedule($broadcast, $when);

        $broadcast->refresh();
        $this->assertSame('scheduled', $broadcast->status);
        $this->assertTrue($broadcast->scheduled_at->equalTo($when));
    }

    // --- targetRecipients -------------------------------------------------

    public function test_target_recipients_for_all_returns_every_tenant(): void
    {
        $sender = $this->createSuperAdmin();
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();
        $tenantC = $this->createTenant();

        $broadcast = $this->service()->compose([
            'title' => 'Semua',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);

        $ids = $recipients->pluck('id')->all();
        $this->assertContains($tenantA->id, $ids);
        $this->assertContains($tenantB->id, $ids);
        $this->assertContains($tenantC->id, $ids);
        $this->assertCount(3, $ids);
    }

    public function test_target_recipients_for_regional_filters_by_provinsi(): void
    {
        $sender = $this->createSuperAdmin();
        $kaltimA = $this->createTenant(['provinsi' => 'Kalimantan Timur']);
        $kaltimB = $this->createTenant(['provinsi' => 'Kalimantan Timur']);
        $jabar = $this->createTenant(['provinsi' => 'Jawa Barat']);

        $broadcast = $this->service()->compose([
            'title' => 'Kaltim',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_REGIONAL,
            'target_filter' => ['provinsi' => 'Kalimantan Timur'],
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);
        $ids = $recipients->pluck('id')->all();

        $this->assertContains($kaltimA->id, $ids);
        $this->assertContains($kaltimB->id, $ids);
        $this->assertNotContains($jabar->id, $ids);
    }

    public function test_target_recipients_for_regional_filters_by_kabupaten(): void
    {
        $sender = $this->createSuperAdmin();
        $kukar = $this->createTenant([
            'provinsi' => 'Kalimantan Timur',
            'kabupaten' => 'Kutai Kartanegara',
        ]);
        $samarinda = $this->createTenant([
            'provinsi' => 'Kalimantan Timur',
            'kabupaten' => 'Samarinda',
        ]);

        $broadcast = $this->service()->compose([
            'title' => 'Kukar',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_REGIONAL,
            'target_filter' => ['kabupaten' => 'Kutai Kartanegara'],
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);
        $ids = $recipients->pluck('id')->all();

        $this->assertContains($kukar->id, $ids);
        $this->assertNotContains($samarinda->id, $ids);
    }

    public function test_target_recipients_for_regional_with_no_filter_returns_empty(): void
    {
        $sender = $this->createSuperAdmin();
        $this->createTenant();

        $broadcast = $this->service()->compose([
            'title' => 'Tanpa Filter',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_REGIONAL,
            'target_filter' => null,
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);

        $this->assertTrue($recipients->isEmpty());
    }

    public function test_target_recipients_for_plan_filters_by_subscription_plan(): void
    {
        $sender = $this->createSuperAdmin();
        $free = $this->createTenant(['subscription_plan' => 'free']);
        $starter = $this->createTenant(['subscription_plan' => 'starter']);
        $enterprise = $this->createTenant(['subscription_plan' => 'enterprise']);

        $broadcast = $this->service()->compose([
            'title' => 'Untuk starter & enterprise',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_PLAN,
            'target_filter' => ['plans' => ['starter', 'enterprise']],
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);
        $ids = $recipients->pluck('id')->all();

        $this->assertContains($starter->id, $ids);
        $this->assertContains($enterprise->id, $ids);
        $this->assertNotContains($free->id, $ids);
    }

    public function test_target_recipients_for_specific_returns_only_listed_tenants(): void
    {
        $sender = $this->createSuperAdmin();
        $a = $this->createTenant();
        $b = $this->createTenant();
        $c = $this->createTenant();

        $broadcast = $this->service()->compose([
            'title' => 'Pilihan',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_SPECIFIC,
            'target_filter' => ['tenant_ids' => [$a->id, $c->id]],
            'sender_id' => $sender->id,
        ]);

        $recipients = $this->service()->targetRecipients($broadcast);
        $ids = $recipients->pluck('id')->all();

        $this->assertContains($a->id, $ids);
        $this->assertContains($c->id, $ids);
        $this->assertNotContains($b->id, $ids);
    }

    // --- history ----------------------------------------------------------

    public function test_history_returns_broadcasts_newest_first(): void
    {
        $sender = $this->createSuperAdmin();

        $first = $this->service()->compose([
            'title' => 'A',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $first->forceFill(['created_at' => now()->subDays(2)])->save();

        $middle = $this->service()->compose([
            'title' => 'B',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $middle->forceFill(['created_at' => now()->subDay()])->save();

        $latest = $this->service()->compose([
            'title' => 'C',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $latest->forceFill(['created_at' => now()])->save();

        $page = $this->service()->history();
        $ids = collect($page->items())->pluck('id')->all();

        $this->assertSame([$latest->id, $middle->id, $first->id], $ids);
    }

    public function test_history_filters_by_status(): void
    {
        Queue::fake();

        $sender = $this->createSuperAdmin();
        $draft = $this->service()->compose([
            'title' => 'Draf',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $scheduled = $this->service()->compose([
            'title' => 'Terjadwal',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $this->service()->schedule($scheduled, now()->addHour());

        $page = $this->service()->history(['status' => 'scheduled']);
        $ids = collect($page->items())->pluck('id')->all();

        $this->assertContains($scheduled->id, $ids);
        $this->assertNotContains($draft->id, $ids);
    }

    public function test_history_filters_by_target_type(): void
    {
        $sender = $this->createSuperAdmin();
        $all = $this->service()->compose([
            'title' => 'Semua',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $regional = $this->service()->compose([
            'title' => 'Regional',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_REGIONAL,
            'target_filter' => ['provinsi' => 'Kalimantan Timur'],
            'sender_id' => $sender->id,
        ]);

        $page = $this->service()->history(['target_type' => BroadcastService::TARGET_REGIONAL]);
        $ids = collect($page->items())->pluck('id')->all();

        $this->assertContains($regional->id, $ids);
        $this->assertNotContains($all->id, $ids);
    }

    public function test_history_filters_by_date_range(): void
    {
        $sender = $this->createSuperAdmin();
        $old = $this->service()->compose([
            'title' => 'Lama',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $old->forceFill(['created_at' => now()->subDays(40)])->save();

        $recent = $this->service()->compose([
            'title' => 'Baru',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);
        $recent->forceFill(['created_at' => now()->subDays(2)])->save();

        $page = $this->service()->history([
            'from' => now()->subDays(7),
            'to' => now(),
        ]);
        $ids = collect($page->items())->pluck('id')->all();

        $this->assertContains($recent->id, $ids);
        $this->assertNotContains($old->id, $ids);
    }

    // --- effectivenessSummary --------------------------------------------

    public function test_effectiveness_summary_aggregates_only_sent_broadcasts_in_window(): void
    {
        $sender = $this->createSuperAdmin();

        // In window, sent: reach 100/read 50 -> rate 0.5
        $sentInWindowA = Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'A',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(2),
            'reach_count' => 100,
            'read_count' => 50,
        ]);
        // In window, sent: reach 200/read 50 -> rate 0.25
        $sentInWindowB = Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'B',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'reach_count' => 200,
            'read_count' => 50,
        ]);
        // Outside window: should be excluded
        Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'Out',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(40),
            'reach_count' => 999,
            'read_count' => 999,
        ]);
        // In window but draft (not sent): excluded
        Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'Draft in window',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'draft',
            'reach_count' => 999,
            'read_count' => 999,
        ]);

        $summary = $this->service()->effectivenessSummary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(300, $summary['total_reach']);
        $this->assertSame(100, $summary['total_read']);
        // Average of 0.5 and 0.25 = 0.375
        $this->assertSame(0.375, $summary['average_read_rate']);
        $this->assertSame(2, $summary['broadcasts_count']);
    }

    public function test_effectiveness_summary_returns_zero_when_no_broadcasts_in_window(): void
    {
        $summary = $this->service()->effectivenessSummary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(0, $summary['total_reach']);
        $this->assertSame(0, $summary['total_read']);
        $this->assertSame(0.0, $summary['average_read_rate']);
        $this->assertSame(0, $summary['broadcasts_count']);
    }

    public function test_effectiveness_summary_skips_broadcasts_with_zero_reach_in_average(): void
    {
        $sender = $this->createSuperAdmin();

        // Reach=0 should NOT contribute (and not divide by zero).
        Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'Empty',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'reach_count' => 0,
            'read_count' => 0,
        ]);
        // Reach=10/Read=10 -> 1.0
        Broadcast::create([
            'sender_id' => $sender->id,
            'title' => 'Full',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'reach_count' => 10,
            'read_count' => 10,
        ]);

        $summary = $this->service()->effectivenessSummary(
            now()->subDays(7),
            now()
        );

        $this->assertSame(10, $summary['total_reach']);
        $this->assertSame(10, $summary['total_read']);
        $this->assertSame(1.0, $summary['average_read_rate']);
        $this->assertSame(2, $summary['broadcasts_count']);
    }

    // --- SendBroadcastJob integration ------------------------------------

    public function test_send_broadcast_job_marks_sent_and_records_reach(): void
    {
        $sender = $this->createSuperAdmin();
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();

        // Create active users belonging to each tenant so the notification
        // delivery has recipients and reach_count reflects actual users.
        User::create([
            'name' => 'Admin A',
            'email' => 'admin-a-broadcast@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin_desa',
            'tenant_id' => $tenantA->id,
            'is_active' => true,
        ]);
        User::create([
            'name' => 'Warga B',
            'email' => 'warga-b-broadcast@test.com',
            'password' => Hash::make('password'),
            'role' => 'warga',
            'tenant_id' => $tenantB->id,
            'is_active' => true,
        ]);

        $broadcast = $this->service()->compose([
            'title' => 'Lengkap',
            'content' => 'x',
            'target_type' => BroadcastService::TARGET_ALL,
            'sender_id' => $sender->id,
        ]);

        // Run the job synchronously to verify its behaviour.
        (new SendBroadcastJob($broadcast))->handle($this->service());

        $broadcast->refresh();
        $this->assertSame('sent', $broadcast->status);
        $this->assertNotNull($broadcast->sent_at);
        $this->assertSame(2, $broadcast->reach_count);
    }
}
