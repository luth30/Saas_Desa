<?php

namespace App\Contracts\Services;

use App\Models\SystemLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * System log service contract for Requirement 22 (Super Admin Log Sistem).
 *
 * Provides a structured audit trail for security events, tenant lifecycle
 * changes, subscription/feature toggles, broadcasts, failed logins, and
 * uncaught exceptions. Records persist for at least 90 days.
 */
interface SystemLogServiceInterface
{
    /**
     * Persist a single log entry.
     *
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $level,
        string $action,
        string $message,
        array $context = [],
        ?int $tenantId = null,
        ?int $userId = null,
        ?string $ipAddress = null,
    ): SystemLog;

    /**
     * Query the system log with optional filters and pagination.
     *
     * Supported filter keys:
     * - level:     string (debug|info|warning|error|critical)
     * - tenant_id: int
     * - user_id:   int
     * - from:      string|\DateTimeInterface (created_at >=)
     * - to:        string|\DateTimeInterface (created_at <=)
     * - search:    string (matches message OR action substring)
     * - per_page:  int (default 25, capped at 100)
     *
     * Results are ordered by `created_at` descending.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SystemLog>
     */
    public function query(array $filters = []): LengthAwarePaginator;

    /**
     * Stream the filtered log set as a CSV download.
     *
     * Uses the same filter keys as {@see query()} but ignores `per_page`.
     *
     * @param  array<string, mixed>  $filters
     */
    public function export(array $filters = []): StreamedResponse;

    /**
     * Delete log entries older than the given number of days.
     *
     * Returns the number of rows removed. Used by the scheduled
     * `system-logs:purge` command to retain logs for at least 90 days.
     */
    public function purgeOlderThan(int $days): int;
}
