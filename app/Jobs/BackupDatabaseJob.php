<?php

namespace App\Jobs;

use App\Models\Backup;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupDatabaseJob implements ShouldQueue
{
    use Queueable;

    /**
     * Disk used to store backup dumps. Backups live under
     * `app/backups/` on the local disk so they sit outside the public/
     * directory and are not tenant-scoped.
     */
    public const DISK = 'local';

    /**
     * Path prefix (relative to the disk root) where backup dumps live.
     */
    public const BACKUP_DIRECTORY = 'backups';

    public function __construct(public readonly int $backupId)
    {
    }

    /**
     * Execute the backup job.
     *
     * The job runs `mysqldump` and pipes the output through gzip,
     * producing a file named `{timestamp}.sql.gz`. On success the
     * backup record is updated with the resulting path, file size, and
     * status "completed". On failure the record is marked "failed" and
     * the captured stderr is stored in the `error` column.
     */
    public function handle(): void
    {
        $backup = Backup::find($this->backupId);

        if ($backup === null) {
            return;
        }

        $backup->forceFill(['status' => 'running'])->save();

        $disk = Storage::disk(self::DISK);
        $disk->makeDirectory(self::BACKUP_DIRECTORY);

        $timestamp = Carbon::now()->format('Y_m_d_His');
        $relativePath = self::BACKUP_DIRECTORY.'/'.$timestamp.'.sql.gz';
        $absolutePath = $disk->path($relativePath);

        $command = $this->buildCommand($absolutePath);

        try {
            $result = Process::run($command);

            if (! $result->successful()) {
                $this->markFailed($backup, $result->errorOutput() ?: $result->output());
                return;
            }

            $size = file_exists($absolutePath) ? (int) filesize($absolutePath) : 0;

            $backup->forceFill([
                'path' => $relativePath,
                'size' => $size,
                'status' => 'completed',
                'error' => null,
                'completed_at' => Carbon::now(),
            ])->save();
        } catch (Throwable $e) {
            $this->markFailed($backup, $e->getMessage());
        }
    }

    /**
     * Build the mysqldump | gzip command that produces the backup file.
     *
     * Connection credentials are sourced from the active database
     * configuration so the dump always targets the same database the
     * application is using. The command is built as a single shell
     * string (suitable for Process::run) so we can pipe through gzip.
     */
    private function buildCommand(string $absolutePath): string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $parts = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--lock-tables=false',
            '-h'.escapeshellarg($host),
            '-P'.escapeshellarg($port),
            '-u'.escapeshellarg($username),
        ];

        if ($password !== '') {
            $parts[] = '-p'.escapeshellarg($password);
        }

        $parts[] = escapeshellarg($database);
        $parts[] = '| gzip > '.escapeshellarg($absolutePath);

        return implode(' ', $parts);
    }

    private function markFailed(Backup $backup, string $error): void
    {
        $backup->forceFill([
            'status' => 'failed',
            'error' => $error !== '' ? $error : 'Unknown error during backup.',
            'completed_at' => Carbon::now(),
        ])->save();
    }
}
