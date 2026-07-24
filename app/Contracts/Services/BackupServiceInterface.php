<?php

namespace App\Contracts\Services;

use App\Models\Backup;
use Illuminate\Support\Collection;

interface BackupServiceInterface
{
    /**
     * Create a new backup record and queue the database backup job.
     *
     * The returned Backup record has status "queued" and an empty `path`
     * which is filled in by BackupDatabaseJob once the dump completes.
     */
    public function createBackup(string $type = 'manual', ?int $userId = null): Backup;

    /**
     * List all backups ordered by creation date descending.
     *
     * @return Collection<int, Backup>
     */
    public function listBackups(): Collection;

    /**
     * Restore the platform database from a completed backup.
     *
     * This is a destructive operation. The backup must be in status
     * "completed" and the backup file must exist on disk; otherwise an
     * exception is thrown and no restore is attempted.
     */
    public function restore(Backup $backup): void;

    /**
     * Register the daily scheduled backup at 02:00 WIB (Asia/Jakarta).
     *
     * Implementations are expected to invoke {@see createBackup} with type
     * "scheduled" and prune retention with {@see pruneOldBackups}.
     */
    public function scheduleDaily(): void;

    /**
     * Prune all backups older than the most recent `$keepCount` backups.
     *
     * Removes both the underlying backup files and the database records
     * for backups beyond the retention window. Returns the number of
     * backups pruned.
     */
    public function pruneOldBackups(int $keepCount = 30): int;
}
