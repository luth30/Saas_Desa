<?php

namespace App\Services;

use App\Contracts\Services\BackupServiceInterface;
use App\Jobs\BackupDatabaseJob;
use App\Models\Backup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BackupService implements BackupServiceInterface
{
    /**
     * Maximum number of backups retained by the daily prune step.
     */
    public const DEFAULT_RETENTION = 30;

    /**
     * Time of day (24h, Asia/Jakarta) when the scheduled backup runs.
     */
    public const SCHEDULE_TIME = '02:00';

    public const SCHEDULE_TIMEZONE = 'Asia/Jakarta';

    /**
     * {@inheritDoc}
     */
    public function createBackup(string $type = 'manual', ?int $userId = null): Backup
    {
        $backup = Backup::create([
            'type' => $type,
            'path' => '',
            'size' => 0,
            'status' => 'queued',
            'triggered_by' => $userId,
        ]);

        BackupDatabaseJob::dispatch($backup->id);

        return $backup;
    }

    /**
     * {@inheritDoc}
     */
    public function listBackups(): Collection
    {
        return Backup::recent()->get();
    }

    /**
     * {@inheritDoc}
     */
    public function restore(Backup $backup): void
    {
        if ($backup->status !== 'completed') {
            throw new RuntimeException(
                "Backup #{$backup->id} cannot be restored: status is '{$backup->status}'."
            );
        }

        $disk = Storage::disk(BackupDatabaseJob::DISK);

        if ($backup->path === '' || ! $disk->exists($backup->path)) {
            throw new RuntimeException(
                "Backup #{$backup->id} cannot be restored: backup file is missing."
            );
        }

        $absolutePath = $disk->path($backup->path);

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $parts = [
            'gunzip -c '.escapeshellarg($absolutePath),
            '|',
            'mysql',
            '-h'.escapeshellarg($host),
            '-P'.escapeshellarg($port),
            '-u'.escapeshellarg($username),
        ];

        if ($password !== '') {
            $parts[] = '-p'.escapeshellarg($password);
        }

        $parts[] = escapeshellarg($database);

        $command = implode(' ', $parts);

        $result = Process::run($command);

        if (! $result->successful()) {
            $stderr = $result->errorOutput() ?: $result->output();
            throw new RuntimeException(
                "Backup #{$backup->id} restore failed: {$stderr}"
            );
        }
    }

    /**
     * {@inheritDoc}
     *
     * Triggers a scheduled backup followed by retention pruning. This is
     * the entry point invoked by the scheduler in `routes/console.php`.
     */
    public function scheduleDaily(): void
    {
        $this->createBackup('scheduled');
        $this->pruneOldBackups();
    }

    /**
     * {@inheritDoc}
     *
     * Backups are pruned by ordering all records by `created_at` desc,
     * keeping the first `$keepCount`, and removing the remainder. Both
     * the backup file (when present) and the database row are removed.
     */
    public function pruneOldBackups(int $keepCount = self::DEFAULT_RETENTION): int
    {
        if ($keepCount < 0) {
            $keepCount = 0;
        }

        $idsToKeep = Backup::recent()
            ->limit($keepCount)
            ->pluck('id')
            ->all();

        $stale = Backup::query()
            ->when(! empty($idsToKeep), fn ($q) => $q->whereNotIn('id', $idsToKeep))
            ->get();

        if ($stale->isEmpty()) {
            return 0;
        }

        $disk = Storage::disk(BackupDatabaseJob::DISK);

        return DB::transaction(function () use ($stale, $disk): int {
            $count = 0;

            foreach ($stale as $backup) {
                if ($backup->path !== '' && $disk->exists($backup->path)) {
                    $disk->delete($backup->path);
                }

                $backup->delete();
                $count++;
            }

            return $count;
        });
    }
}
