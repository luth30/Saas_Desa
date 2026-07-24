<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\BackupServiceInterface;
use App\Jobs\BackupDatabaseJob;
use App\Models\Backup;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class BackupServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // BackupService writes dumps to the local disk under
        // backups/. Faking the disk gives us a clean temp root for
        // every test.
        Storage::fake(BackupDatabaseJob::DISK);
    }

    private function service(): BackupService
    {
        return app(BackupService::class);
    }

    private function createSuperAdmin(): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => 'Super Admin '.$counter,
            'email' => "superadmin{$counter}@example.test",
            'password' => Hash::make('secret-password'),
            'tenant_id' => null,
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    // --- container binding ------------------------------------------------

    public function test_service_is_bound_to_interface(): void
    {
        $this->assertInstanceOf(
            BackupService::class,
            app(BackupServiceInterface::class)
        );
    }

    // --- createBackup -----------------------------------------------------

    public function test_create_backup_persists_record_with_status_queued(): void
    {
        Queue::fake();
        $admin = $this->createSuperAdmin();

        $backup = $this->service()->createBackup('manual', $admin->id);

        $this->assertSame('manual', $backup->type);
        $this->assertSame('queued', $backup->status);
        $this->assertSame(0, $backup->size);
        $this->assertSame($admin->id, $backup->triggered_by);
        $this->assertDatabaseHas('backups', [
            'id' => $backup->id,
            'status' => 'queued',
            'type' => 'manual',
        ]);
    }

    public function test_create_backup_dispatches_backup_database_job(): void
    {
        Queue::fake();

        $backup = $this->service()->createBackup('manual');

        Queue::assertPushed(
            BackupDatabaseJob::class,
            fn (BackupDatabaseJob $job) => $job->backupId === $backup->id
        );
    }

    public function test_create_backup_defaults_to_manual_type(): void
    {
        Queue::fake();

        $backup = $this->service()->createBackup();

        $this->assertSame('manual', $backup->type);
        $this->assertNull($backup->triggered_by);
    }

    public function test_create_backup_supports_scheduled_type(): void
    {
        Queue::fake();

        $backup = $this->service()->createBackup('scheduled');

        $this->assertSame('scheduled', $backup->type);
    }

    // --- listBackups ------------------------------------------------------

    public function test_list_backups_returns_records_ordered_by_recent(): void
    {
        Queue::fake();

        Carbon::setTestNow(Carbon::now()->subDays(2));
        Backup::create([
            'type' => 'manual',
            'path' => '',
            'size' => 0,
            'status' => 'completed',
        ]);

        Carbon::setTestNow(Carbon::now()->addDays(2));
        $newer = Backup::create([
            'type' => 'manual',
            'path' => '',
            'size' => 0,
            'status' => 'completed',
        ]);

        Carbon::setTestNow();

        $list = $this->service()->listBackups();

        $this->assertCount(2, $list);
        $this->assertSame($newer->id, $list->first()->id);
    }

    public function test_list_backups_returns_empty_collection_when_no_records(): void
    {
        $list = $this->service()->listBackups();

        $this->assertCount(0, $list);
    }

    // --- pruneOldBackups --------------------------------------------------

    public function test_prune_old_backups_keeps_only_the_n_most_recent(): void
    {
        $disk = Storage::disk(BackupDatabaseJob::DISK);
        $disk->makeDirectory('backups');

        // Build 5 backups, each with a real file on the fake disk and a
        // distinct creation timestamp so ordering is deterministic.
        $base = Carbon::now()->startOfDay()->subDays(5);
        $backups = [];
        for ($i = 0; $i < 5; $i++) {
            Carbon::setTestNow($base->copy()->addDays($i));
            $relative = "backups/old_{$i}.sql.gz";
            $disk->put($relative, "dump-{$i}");
            $backups[] = Backup::create([
                'type' => 'manual',
                'path' => $relative,
                'size' => 7,
                'status' => 'completed',
            ]);
        }
        Carbon::setTestNow();

        $pruned = $this->service()->pruneOldBackups(2);

        // 5 total, keep 2, prune 3.
        $this->assertSame(3, $pruned);
        $this->assertSame(2, Backup::count());

        // Surviving rows are the two most recent (last two created).
        $remaining = Backup::recent()->pluck('id')->all();
        $this->assertSame(
            [$backups[4]->id, $backups[3]->id],
            $remaining,
        );

        // Pruned files are gone, kept files remain.
        $this->assertFalse($disk->exists('backups/old_0.sql.gz'));
        $this->assertFalse($disk->exists('backups/old_1.sql.gz'));
        $this->assertFalse($disk->exists('backups/old_2.sql.gz'));
        $this->assertTrue($disk->exists('backups/old_3.sql.gz'));
        $this->assertTrue($disk->exists('backups/old_4.sql.gz'));
    }

    public function test_prune_old_backups_default_retention_is_thirty(): void
    {
        // Create 32 backups with distinct timestamps so the ordering is
        // deterministic and the default retention keeps exactly 30.
        $base = Carbon::now()->startOfDay()->subMinutes(40);
        for ($i = 0; $i < 32; $i++) {
            Carbon::setTestNow($base->copy()->addMinutes($i));
            Backup::create([
                'type' => 'manual',
                'path' => '',
                'size' => 0,
                'status' => 'completed',
            ]);
        }
        Carbon::setTestNow();

        $pruned = $this->service()->pruneOldBackups();

        $this->assertSame(2, $pruned);
        $this->assertSame(30, Backup::count());
    }

    public function test_prune_old_backups_returns_zero_when_within_limit(): void
    {
        for ($i = 0; $i < 3; $i++) {
            Backup::create([
                'type' => 'manual',
                'path' => '',
                'size' => 0,
                'status' => 'completed',
            ]);
        }

        $this->assertSame(0, $this->service()->pruneOldBackups(30));
        $this->assertSame(3, Backup::count());
    }

    public function test_prune_old_backups_skips_missing_files_gracefully(): void
    {
        Carbon::setTestNow(Carbon::now()->subDay());
        Backup::create([
            'type' => 'manual',
            'path' => 'backups/missing_file.sql.gz',
            'size' => 0,
            'status' => 'completed',
        ]);

        Carbon::setTestNow(Carbon::now()->addDay());
        $kept = Backup::create([
            'type' => 'manual',
            'path' => '',
            'size' => 0,
            'status' => 'completed',
        ]);
        Carbon::setTestNow();

        $pruned = $this->service()->pruneOldBackups(1);

        $this->assertSame(1, $pruned);
        $this->assertTrue(Backup::whereKey($kept->id)->exists());
    }

    // --- restore ----------------------------------------------------------

    public function test_restore_throws_when_backup_not_completed(): void
    {
        $backup = Backup::create([
            'type' => 'manual',
            'path' => 'backups/never.sql.gz',
            'size' => 0,
            'status' => 'queued',
        ]);

        $this->expectException(RuntimeException::class);
        $this->service()->restore($backup);
    }

    public function test_restore_throws_when_backup_file_missing(): void
    {
        $backup = Backup::create([
            'type' => 'manual',
            'path' => 'backups/missing.sql.gz',
            'size' => 0,
            'status' => 'completed',
        ]);

        $this->expectException(RuntimeException::class);
        $this->service()->restore($backup);
    }

    public function test_restore_runs_mysql_command_on_completed_backup(): void
    {
        Process::fake();
        $disk = Storage::disk(BackupDatabaseJob::DISK);
        $disk->put('backups/restorable.sql.gz', 'dump');

        $backup = Backup::create([
            'type' => 'manual',
            'path' => 'backups/restorable.sql.gz',
            'size' => 4,
            'status' => 'completed',
        ]);

        $this->service()->restore($backup);

        Process::assertRan(fn ($process) => str_contains((string) $process->command, 'gunzip -c')
            && str_contains((string) $process->command, '| mysql'));
    }
}
