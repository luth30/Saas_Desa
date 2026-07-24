<?php

namespace App\Console\Commands;

use App\Contracts\Services\SystemLogServiceInterface;
use Illuminate\Console\Command;

/**
 * Removes log entries older than the platform's retention window.
 *
 * Requirement 22.5 mandates retaining system logs for at least 90 days;
 * older entries may be archived or deleted. This command performs the
 * deletion and is registered for daily execution in routes/console.php.
 */
class PurgeSystemLogs extends Command
{
    /**
     * @var string
     */
    protected $signature = 'system-logs:purge {--days=90 : Retention window in days; entries older than this are deleted}';

    /**
     * @var string
     */
    protected $description = 'Purge system_logs entries older than the configured retention window (default 90 days)';

    public function handle(SystemLogServiceInterface $logs): int
    {
        $days = (int) $this->option('days');

        if ($days < 0) {
            $this->error('Retention window must be non-negative.');

            return self::INVALID;
        }

        $deleted = $logs->purgeOlderThan($days);

        $this->info(sprintf(
            'Purged %d system log entr%s older than %d day%s.',
            $deleted,
            $deleted === 1 ? 'y' : 'ies',
            $days,
            $days === 1 ? '' : 's',
        ));

        return self::SUCCESS;
    }
}
