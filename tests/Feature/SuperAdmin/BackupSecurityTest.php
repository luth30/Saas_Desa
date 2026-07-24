<?php

namespace Tests\Feature\SuperAdmin;

use App\Contracts\Services\BackupServiceInterface;
use App\Livewire\SuperAdmin\BackupSecurity;
use App\Models\Backup;
use App\Models\BlockedIp;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Integration coverage for Task 10.12 — Super Admin Backup & Keamanan
 * (Requirements 23.1, 23.2, 23.4, 23.5, 23.6).
 *
 * Validates:
 *   - Page renders for super_admin with backup history and security overview
 *   - "Backup Sekarang" triggers a manual backup via BackupService
 *   - Restore confirmation dialog requires typing platform name
 *   - Failed login attempts grouped by IP in last 24h
 *   - Block IP action creates a BlockedIp record
 *   - Active sessions count is displayed
 */
class BackupSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Platform Operator',
            'email' => 'ops-' . uniqid() . '@desaetam.id',
            'password' => Hash::make('platform-secret'),
            'role' => AuthService::ROLE_SUPER_ADMIN,
            'tenant_id' => null,
            'is_active' => true,
        ]);
    }

    private function createBackup(array $overrides = []): Backup
    {
        return Backup::create(array_merge([
            'type' => 'manual',
            'path' => 'backups/test-backup.sql.gz',
            'size' => 1024000,
            'status' => 'completed',
            'triggered_by' => null,
            'completed_at' => Carbon::now(),
        ], $overrides));
    }

    // --- Rendering (Requirement 23.1) ------------------------------------

    public function test_backup_security_page_renders_for_super_admin(): void
    {
        $admin = $this->createSuperAdmin();

        $this->createBackup(['type' => 'scheduled', 'size' => 2048000]);

        $this->actingAs($admin)
            ->get(route('super-admin.backup-security'))
            ->assertOk()
            ->assertSee('Riwayat Backup')
            ->assertSee('Login Gagal');
    }

    public function test_backup_history_displays_timestamp_type_size_status(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $backup = $this->createBackup([
            'type' => 'manual',
            'size' => 5242880, // 5 MB
            'status' => 'completed',
        ]);

        Livewire::test(BackupSecurity::class)
            ->assertSee('Manual')
            ->assertSee('5 MB')
            ->assertSee('Selesai');
    }

    // --- Create Backup (Requirement 23.2) --------------------------------

    public function test_create_backup_triggers_manual_backup(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        Livewire::test(BackupSecurity::class)
            ->call('createBackup');

        // The backup job may run synchronously (sync driver) so status
        // could be 'queued' or 'completed'. We verify the record exists
        // with the correct type and trigger user.
        $this->assertDatabaseHas('backups', [
            'type' => 'manual',
            'triggered_by' => $admin->id,
        ]);
    }

    // --- Restore Confirmation (Requirement 23.4) -------------------------

    public function test_restore_requires_typing_platform_name(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $backup = $this->createBackup();

        Livewire::test(BackupSecurity::class)
            ->call('startRestore', $backup->id)
            ->assertSet('restoreId', $backup->id)
            ->set('confirmText', 'wrong-name')
            ->call('restore')
            ->assertHasErrors('confirmText');
    }

    public function test_cancel_restore_clears_state(): void
    {
        $this->actingAs($this->createSuperAdmin());

        $backup = $this->createBackup();

        Livewire::test(BackupSecurity::class)
            ->call('startRestore', $backup->id)
            ->assertSet('restoreId', $backup->id)
            ->call('cancelRestore')
            ->assertSet('restoreId', null)
            ->assertSet('confirmText', '');
    }

    // --- Failed Login Attempts (Requirement 23.5) ------------------------

    public function test_failed_logins_grouped_by_ip_in_last_24h(): void
    {
        $this->actingAs($this->createSuperAdmin());

        // Create failed login attempts from two IPs
        SystemLog::create([
            'level' => 'warning',
            'action' => BackupSecurity::FAILED_LOGIN_ACTION,
            'message' => 'Login failed for user@example.com',
            'ip_address' => '192.168.1.100',
            'created_at' => Carbon::now()->subHours(2),
        ]);

        SystemLog::create([
            'level' => 'warning',
            'action' => BackupSecurity::FAILED_LOGIN_ACTION,
            'message' => 'Login failed for user@example.com',
            'ip_address' => '192.168.1.100',
            'created_at' => Carbon::now()->subHour(),
        ]);

        SystemLog::create([
            'level' => 'warning',
            'action' => BackupSecurity::FAILED_LOGIN_ACTION,
            'message' => 'Login failed for admin@example.com',
            'ip_address' => '10.0.0.5',
            'created_at' => Carbon::now()->subMinutes(30),
        ]);

        // Old entry (>24h) should not appear
        SystemLog::create([
            'level' => 'warning',
            'action' => BackupSecurity::FAILED_LOGIN_ACTION,
            'message' => 'Login failed for old@example.com',
            'ip_address' => '172.16.0.1',
            'created_at' => Carbon::now()->subHours(25),
        ]);

        Livewire::test(BackupSecurity::class)
            ->assertSee('192.168.1.100')
            ->assertSee('10.0.0.5')
            ->assertDontSee('172.16.0.1');
    }

    // --- Block IP (Requirement 23.6) -------------------------------------

    public function test_block_ip_creates_blocked_ip_record(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        Livewire::test(BackupSecurity::class)
            ->set('blockIpAddress', '198.51.100.42')
            ->set('blockReason', 'Brute force attempts')
            ->call('blockIp');

        $this->assertDatabaseHas('blocked_ips', [
            'ip_address' => '198.51.100.42',
            'reason' => 'Brute force attempts',
            'blocked_by' => $admin->id,
        ]);
    }

    public function test_block_ip_validates_ip_format(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BackupSecurity::class)
            ->set('blockIpAddress', 'not-an-ip')
            ->call('blockIp')
            ->assertHasErrors('blockIpAddress');
    }

    public function test_unblock_ip_removes_blocked_ip_record(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $blocked = BlockedIp::create([
            'ip_address' => '203.0.113.10',
            'reason' => 'Test block',
            'blocked_by' => $admin->id,
            'expires_at' => null,
        ]);

        Livewire::test(BackupSecurity::class)
            ->call('unblockIp', $blocked->id);

        $this->assertDatabaseMissing('blocked_ips', [
            'id' => $blocked->id,
        ]);
    }

    // --- Active Sessions -------------------------------------------------

    public function test_active_sessions_count_displayed(): void
    {
        $this->actingAs($this->createSuperAdmin());

        Livewire::test(BackupSecurity::class)
            ->assertSee('Sesi Aktif');
    }
}
