<?php

namespace App\Services;

use App\Contracts\Services\StorageMonitorInterface;
use App\DTOs\StorageUsage;
use App\Models\Tenant;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class StorageMonitor implements StorageMonitorInterface
{
    /**
     * Per-plan storage quotas in bytes (Requirement 20.3).
     *
     * - free       =   500 MB
     * - starter    =     5 GB
     * - enterprise =    50 GB
     *
     * @var array<string, int>
     */
    public const QUOTAS = [
        'free'       =>     500 * 1024 * 1024,
        'starter'    => 5  * 1024 * 1024 * 1024,
        'enterprise' => 50 * 1024 * 1024 * 1024,
    ];

    /**
     * Threshold (fraction of quota) at which the tenant enters "warn" state
     * (Requirement 20.4).
     */
    public const WARN_THRESHOLD = 0.80;

    /**
     * Cache TTL for per-tenant usage in seconds (30 minutes per Requirement
     * 20.2 / 26.6).
     */
    public const USAGE_CACHE_TTL = 1800;

    /**
     * Number of "top tenants" returned alongside platform-wide totals.
     */
    public const PLATFORM_TOP_LIMIT = 20;

    /**
     * Category prefixes (relative to `tenants/{id}/`) used by the breakdown.
     *
     * Order matters — the first matching prefix wins, so more specific
     * prefixes should come before generic ones.
     *
     * @var array<string, string>
     */
    public const BREAKDOWN_CATEGORIES = [
        'reports'      => 'reports/',
        'news_images'  => 'news_images/',
        'gallery'      => 'gallery/',
        'umkm'         => 'umkm/',
        'branding'     => 'branding/',
    ];

    /**
     * {@inheritDoc}
     */
    public function tenantUsage(Tenant $tenant): StorageUsage
    {
        $bytesUsed = Cache::remember(
            $this->usageCacheKey($tenant),
            self::USAGE_CACHE_TTL,
            fn (): int => $this->computeTenantBytes($tenant),
        );

        return $this->buildUsage($tenant, $bytesUsed);
    }

    /**
     * {@inheritDoc}
     */
    public function platformUsage(): array
    {
        $totalUsed = 0;
        $totalAllocated = 0;
        $rows = [];

        Tenant::query()
            ->orderBy('id')
            ->get()
            ->each(function (Tenant $tenant) use (&$totalUsed, &$totalAllocated, &$rows): void {
                $usage = $this->tenantUsage($tenant);

                $totalUsed += $usage->bytesUsed;
                $totalAllocated += $usage->bytesQuota;

                $rows[] = [
                    'tenant_id' => $tenant->id,
                    'name' => $tenant->name,
                    'bytes_used' => $usage->bytesUsed,
                    'bytes_quota' => $usage->bytesQuota,
                    'percentage' => $usage->percentage,
                    'status' => $usage->status,
                ];
            });

        // Heaviest consumers first; cap to PLATFORM_TOP_LIMIT for the UI.
        usort($rows, static fn (array $a, array $b): int => $b['bytes_used'] <=> $a['bytes_used']);

        return [
            'total_used' => $totalUsed,
            'total_allocated' => $totalAllocated,
            'top_tenants' => array_slice($rows, 0, self::PLATFORM_TOP_LIMIT),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function quotaForPlan(string $plan): int
    {
        return self::QUOTAS[$plan] ?? self::QUOTAS['free'];
    }

    /**
     * {@inheritDoc}
     *
     * A non-positive byte count is always allowed (nothing is being stored)
     * to keep the contract simple for callers performing pre-checks before
     * the request body has been received.
     */
    public function canUpload(Tenant $tenant, int $bytes): bool
    {
        if ($bytes <= 0) {
            return true;
        }

        $usage = $this->tenantUsage($tenant);

        return ($usage->bytesUsed + $bytes) <= $usage->bytesQuota;
    }

    /**
     * {@inheritDoc}
     */
    public function breakdown(Tenant $tenant): array
    {
        $disk = $this->disk();
        $tenantRoot = $this->tenantRoot($tenant);

        $totals = array_fill_keys(array_keys(self::BREAKDOWN_CATEGORIES), 0);
        $totals['other'] = 0;

        if (! $disk->exists($tenantRoot)) {
            return $totals;
        }

        foreach ($disk->allFiles($tenantRoot) as $file) {
            $relative = ltrim(substr($file, strlen($tenantRoot)), '/');
            $size = (int) $disk->size($file);
            $matched = false;

            foreach (self::BREAKDOWN_CATEGORIES as $category => $prefix) {
                if (str_starts_with($relative, $prefix)) {
                    $totals[$category] += $size;
                    $matched = true;
                    break;
                }
            }

            if (! $matched) {
                $totals['other'] += $size;
            }
        }

        return $totals;
    }

    /**
     * {@inheritDoc}
     */
    public function refreshCache(Tenant $tenant): StorageUsage
    {
        Cache::forget($this->usageCacheKey($tenant));

        $bytesUsed = $this->computeTenantBytes($tenant);

        // Re-prime the cache so the next read does not have to re-scan.
        Cache::put($this->usageCacheKey($tenant), $bytesUsed, self::USAGE_CACHE_TTL);

        // Persist the snapshot on the tenant record so the Super Admin list
        // can render the figure without re-scanning the filesystem.
        $tenant->forceFill([
            'storage_used_bytes' => $bytesUsed,
            'storage_calculated_at' => now(),
        ])->save();

        return $this->buildUsage($tenant, $bytesUsed);
    }

    /**
     * Sum the size of every file stored under `tenants/{id}/` on the default
     * disk.
     */
    private function computeTenantBytes(Tenant $tenant): int
    {
        $disk = $this->disk();
        $root = $this->tenantRoot($tenant);

        if (! $disk->exists($root)) {
            return 0;
        }

        $total = 0;
        foreach ($disk->allFiles($root) as $file) {
            $total += (int) $disk->size($file);
        }

        return $total;
    }

    /**
     * Build a StorageUsage DTO from raw byte usage and the tenant's quota.
     */
    private function buildUsage(Tenant $tenant, int $bytesUsed): StorageUsage
    {
        $quota = $this->quotaForPlan((string) ($tenant->subscription_plan ?? 'free'));

        $percentage = $quota > 0
            ? round(($bytesUsed / $quota) * 100, 2)
            : 0.0;

        $status = $this->statusFor($bytesUsed, $quota);

        return new StorageUsage(
            bytesUsed: $bytesUsed,
            bytesQuota: $quota,
            percentage: (float) $percentage,
            status: $status,
        );
    }

    /**
     * Map the (used, quota) pair to the textual status used by the UI and
     * upload-blocking logic.
     */
    private function statusFor(int $bytesUsed, int $bytesQuota): string
    {
        if ($bytesQuota <= 0) {
            return StorageUsage::STATUS_OK;
        }

        $ratio = $bytesUsed / $bytesQuota;

        if ($ratio >= 1.0) {
            return StorageUsage::STATUS_EXCEEDED;
        }

        if ($ratio >= self::WARN_THRESHOLD) {
            return StorageUsage::STATUS_WARN;
        }

        return StorageUsage::STATUS_OK;
    }

    /**
     * Filesystem path prefix for the tenant's directory.
     */
    private function tenantRoot(Tenant $tenant): string
    {
        return "tenants/{$tenant->id}";
    }

    /**
     * Cache key for a single tenant's usage figure.
     */
    private function usageCacheKey(Tenant $tenant): string
    {
        return "tenant:{$tenant->id}:storage:used";
    }

    /**
     * The disk used for tenant-scoped uploads. Resolved via the Storage
     * facade so the driver is configurable (local in dev, s3 in prod).
     */
    private function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.default'));
    }
}
