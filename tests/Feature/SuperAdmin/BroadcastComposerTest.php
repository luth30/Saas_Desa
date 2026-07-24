<?php

namespace Tests\Feature\SuperAdmin;

use App\Jobs\SendBroadcastJob;
use App\Livewire\SuperAdmin\BroadcastComposer;
use App\Models\Broadcast;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\BroadcastService;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Coverage for the Super Admin → Siaran Pengumuman page (Requirements 21.1–21.7).
 *
 * Validates the BroadcastComposer Livewire component end-to-end:
 *
 *   - Renders for an authenticated super_admin (Requirements 12.1, 21.1).
 *   - submit() with scheduleMode='draft' creates a broadcast in `draft`
 *     status without dispatching the delivery job (Requirement 21.5).
 *   - submit() with scheduleMode='now' transitions the broadcast to
 *     `queued` and dispatches SendBroadcastJob (Requirement 21.3).
 *   - submit() with scheduleMode='scheduled' stores `status=scheduled`
 *     and `scheduled_at` (Requirement 21.4).
 *   - History filters narrow the table by status and date range
 *     (Requirement 21.6).
 *   - The effectiveness panel exposes total reach and average read rate
 *     for the trailing window (Requirement 21.7).
 */
class BroadcastComposerTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'super-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        $suffix = Str::lower(Str::random(8));

        return Tenant::create(array_merge([
            'name' => 'Desa Test '.$suffix,
            'slug' => 'desa-test-'.$suffix,
            'domain' => 'desa-test-'.$suffix.'.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => FeatureFlagService::PLAN_FREE,
            'subscription_expires_at' => null,
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ], $overrides));
    }

    // --- Rendering -------------------------------------------------------

    public function test_page_renders_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->get(route('super-admin.broadcasts'))
            ->assertOk()
            ->assertSee('Siaran Pengumuman')
            ->assertSee('Komposisi Siaran')
            ->assertSee('Riwayat Siaran')
            ->assertSee('Efektivitas Siaran', false);
    }

    public function test_page_redirects_non_super_admin_users(): void
    {
        $tenant = $this->createTenant();

        $admin = User::create([
            'name' => 'Admin Desa',
            'email' => 'admin-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => AuthService::ROLE_ADMIN_DESA,
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('super-admin.broadcasts'))
            ->assertRedirect('/super-admin/login');
    }

    // --- Submit: draft ---------------------------------------------------

    public function test_submit_with_draft_mode_creates_broadcast_without_dispatching_job(): void
    {
        Queue::fake();
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Pengumuman Draft')
            ->set('content', 'Isi siaran yang masih disimpan sebagai draft.')
            ->set('targetType', BroadcastService::TARGET_ALL)
            ->set('scheduleMode', BroadcastComposer::MODE_DRAFT)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('broadcasts', [
            'title' => 'Pengumuman Draft',
            'status' => 'draft',
            'target_type' => BroadcastService::TARGET_ALL,
        ]);

        Queue::assertNotPushed(SendBroadcastJob::class);
    }

    // --- Submit: send now ------------------------------------------------

    public function test_submit_with_now_mode_dispatches_job_and_marks_queued(): void
    {
        Queue::fake();
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Pengumuman Sekarang')
            ->set('content', 'Server akan dipelihara sebentar lagi.')
            ->set('targetType', BroadcastService::TARGET_ALL)
            ->set('scheduleMode', BroadcastComposer::MODE_NOW)
            ->call('submit')
            ->assertHasNoErrors();

        $broadcast = Broadcast::where('title', 'Pengumuman Sekarang')->first();
        $this->assertNotNull($broadcast);
        $this->assertSame('queued', $broadcast->status);
        $this->assertNull($broadcast->scheduled_at);

        Queue::assertPushed(SendBroadcastJob::class, function (SendBroadcastJob $job) use ($broadcast) {
            return $job->broadcast->id === $broadcast->id;
        });
    }

    // --- Submit: scheduled -----------------------------------------------

    public function test_submit_with_scheduled_mode_sets_scheduled_at(): void
    {
        Carbon::setTestNow('2026-01-15 09:00:00');

        $this->actingAs($this->createSuperAdmin());

        $when = '2026-01-20T10:00';

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Pengumuman Terjadwal')
            ->set('content', 'Pemeliharaan server pada hari Sabtu.')
            ->set('targetType', BroadcastService::TARGET_ALL)
            ->set('scheduleMode', BroadcastComposer::MODE_SCHEDULED)
            ->set('scheduledAt', $when)
            ->call('submit')
            ->assertHasNoErrors();

        $broadcast = Broadcast::where('title', 'Pengumuman Terjadwal')->first();
        $this->assertNotNull($broadcast);
        $this->assertSame('scheduled', $broadcast->status);
        $this->assertNotNull($broadcast->scheduled_at);
        $this->assertTrue(
            Carbon::parse($when)->equalTo($broadcast->scheduled_at),
            'Scheduled timestamp should match the value submitted by the form.'
        );

        Carbon::setTestNow();
    }

    public function test_submit_rejects_scheduled_mode_without_future_timestamp(): void
    {
        Carbon::setTestNow('2026-01-15 09:00:00');

        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Tanpa jadwal')
            ->set('content', 'Konten singkat.')
            ->set('targetType', BroadcastService::TARGET_ALL)
            ->set('scheduleMode', BroadcastComposer::MODE_SCHEDULED)
            ->set('scheduledAt', '2026-01-01T08:00') // already in the past
            ->call('submit')
            ->assertHasErrors(['scheduledAt']);

        Carbon::setTestNow();
    }

    // --- Validation: target-specific filters -----------------------------

    public function test_submit_requires_plans_when_target_is_plan(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Plan tanpa pilihan')
            ->set('content', 'Konten.')
            ->set('targetType', BroadcastService::TARGET_PLAN)
            ->set('targetFilter.plans', [])
            ->set('scheduleMode', BroadcastComposer::MODE_DRAFT)
            ->call('submit')
            ->assertHasErrors(['targetFilter.plans']);
    }

    public function test_submit_requires_tenant_ids_when_target_is_specific(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Spesifik tanpa pilihan')
            ->set('content', 'Konten.')
            ->set('targetType', BroadcastService::TARGET_SPECIFIC)
            ->set('targetFilter.tenant_ids', [])
            ->set('scheduleMode', BroadcastComposer::MODE_DRAFT)
            ->call('submit')
            ->assertHasErrors(['targetFilter.tenant_ids']);
    }

    public function test_submit_persists_target_filter_for_specific_tenants(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();

        Livewire::test(BroadcastComposer::class)
            ->set('title', 'Untuk dua tenant saja')
            ->set('content', 'Pengumuman terbatas.')
            ->set('targetType', BroadcastService::TARGET_SPECIFIC)
            ->set('targetFilter.tenant_ids', [$tenantA->id, $tenantB->id])
            ->set('scheduleMode', BroadcastComposer::MODE_DRAFT)
            ->call('submit')
            ->assertHasNoErrors();

        $broadcast = Broadcast::where('title', 'Untuk dua tenant saja')->first();
        $this->assertNotNull($broadcast);
        $this->assertSame(BroadcastService::TARGET_SPECIFIC, $broadcast->target_type);
        $this->assertSame(
            ['tenant_ids' => [$tenantA->id, $tenantB->id]],
            $broadcast->target_filter,
        );
    }

    // --- History filters -------------------------------------------------

    public function test_history_status_filter_narrows_results(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Draf Lama',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'draft',
        ]);

        Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Sudah Terkirim',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subHour(),
            'reach_count' => 10,
            'read_count' => 5,
        ]);

        Livewire::test(BroadcastComposer::class)
            ->set('statusFilter', 'sent')
            ->assertSee('Sudah Terkirim')
            ->assertDontSee('Draf Lama');
    }

    public function test_history_date_range_filter_narrows_results(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Created 40 days ago — outside the [-7, today] window.
        $old = Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Siaran Lama',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(40),
        ]);
        $old->forceFill(['created_at' => now()->subDays(40)])->save();

        // Created 2 days ago — inside the window.
        $recent = Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Siaran Baru',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(2),
        ]);
        $recent->forceFill(['created_at' => now()->subDays(2)])->save();

        Livewire::test(BroadcastComposer::class)
            ->set('fromDate', now()->subDays(7)->toDateString())
            ->set('toDate', now()->toDateString())
            ->assertSee('Siaran Baru')
            ->assertDontSee('Siaran Lama');
    }

    // --- Resend ----------------------------------------------------------

    public function test_resend_broadcast_redispatches_job_and_resets_counters(): void
    {
        Queue::fake();

        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $broadcast = Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Sudah Pernah Dikirim',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'reach_count' => 7,
            'read_count' => 3,
        ]);

        Livewire::test(BroadcastComposer::class)
            ->call('resendBroadcast', $broadcast->id);

        $broadcast->refresh();
        $this->assertSame('queued', $broadcast->status);
        $this->assertNull($broadcast->sent_at);
        $this->assertSame(0, $broadcast->reach_count);
        $this->assertSame(0, $broadcast->read_count);

        Queue::assertPushed(SendBroadcastJob::class, function (SendBroadcastJob $job) use ($broadcast) {
            return $job->broadcast->id === $broadcast->id;
        });
    }

    // --- Effectiveness panel --------------------------------------------

    public function test_effectiveness_panel_aggregates_recent_reach_and_read_rate(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // In-window: reach 100/read 50 -> rate 0.5
        Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'A',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDay(),
            'reach_count' => 100,
            'read_count' => 50,
        ]);

        // In-window: reach 200/read 50 -> rate 0.25 (avg = 0.375)
        Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'B',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(3),
            'reach_count' => 200,
            'read_count' => 50,
        ]);

        // Outside the 30-day window — should be excluded.
        Broadcast::create([
            'sender_id' => $admin->id,
            'title' => 'Lama',
            'content' => 'x',
            'target_type' => 'all',
            'status' => 'sent',
            'sent_at' => now()->subDays(40),
            'reach_count' => 999,
            'read_count' => 999,
        ]);

        $component = Livewire::test(BroadcastComposer::class);

        $effectiveness = $component->viewData('effectiveness');

        $this->assertSame(300, $effectiveness['total_reach']);
        $this->assertSame(100, $effectiveness['total_read']);
        $this->assertSame(0.375, $effectiveness['average_read_rate']);
        $this->assertSame(2, $effectiveness['broadcasts_count']);
    }
}
