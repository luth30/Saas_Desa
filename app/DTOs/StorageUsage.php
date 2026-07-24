<?php

namespace App\DTOs;

/**
 * Snapshot of a tenant's storage footprint relative to its subscription quota.
 *
 * - `bytesUsed` is the live or cached sum of file sizes under the tenant's
 *   directory on the configured storage disk.
 * - `bytesQuota` is the byte allowance for the tenant's subscription plan.
 * - `percentage` is `bytesUsed / bytesQuota * 100`, in the range [0, +inf).
 *   When the quota is zero the percentage is reported as 0 to avoid
 *   division-by-zero noise — callers should not encounter a zero quota in
 *   practice because every plan has a positive allocation.
 * - `status` is one of:
 *     - "ok"        — under the warn threshold (80%)
 *     - "warn"      — at or above the warn threshold but below 100%
 *     - "exceeded"  — at or above 100% of the quota
 */
final class StorageUsage
{
    public const STATUS_OK = 'ok';
    public const STATUS_WARN = 'warn';
    public const STATUS_EXCEEDED = 'exceeded';

    public function __construct(
        public readonly int $bytesUsed,
        public readonly int $bytesQuota,
        public readonly float $percentage,
        public readonly string $status,
    ) {
    }

    /**
     * @return array{bytes_used: int, bytes_quota: int, percentage: float, status: string}
     */
    public function toArray(): array
    {
        return [
            'bytes_used' => $this->bytesUsed,
            'bytes_quota' => $this->bytesQuota,
            'percentage' => $this->percentage,
            'status' => $this->status,
        ];
    }
}
