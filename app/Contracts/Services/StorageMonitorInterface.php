<?php

namespace App\Contracts\Services;

use App\DTOs\StorageUsage;
use App\Models\Tenant;

interface StorageMonitorInterface
{
    /**
     * Compute (or read from cache) the storage footprint for a single tenant.
     *
     * Sums the size of all files stored under `tenants/{tenant_id}/` on the
     * default disk and compares the total against the quota for the tenant's
     * subscription plan.
     */
    public function tenantUsage(Tenant $tenant): StorageUsage;

    /**
     * Aggregate usage across every tenant on the platform.
     *
     * Returns:
     * - total_used:       sum of bytes used by every tenant
     * - total_allocated:  sum of bytes allocated (quota) by every tenant
     * - top_tenants:      list of the heaviest tenants (id, name, bytes_used,
     *                     bytes_quota, percentage) capped to a small number
     *                     suitable for the Super Admin dashboard.
     *
     * @return array{total_used: int, total_allocated: int, top_tenants: array<int, array<string, mixed>>}
     */
    public function platformUsage(): array;

    /**
     * Resolve the byte quota for a subscription plan.
     *
     * Unknown plans fall back to the free plan quota so the platform fails
     * closed rather than open.
     */
    public function quotaForPlan(string $plan): int;

    /**
     * Determine whether the tenant has enough remaining quota to accept a
     * file upload of the given size in bytes.
     */
    public function canUpload(Tenant $tenant, int $bytes): bool;

    /**
     * Break down the tenant's storage usage by category so the Super Admin
     * UI can show "where did the space go?".
     *
     * Categories: reports, news_images, gallery, umkm, branding, other.
     *
     * @return array<string, int>
     */
    public function breakdown(Tenant $tenant): array;

    /**
     * Force a recompute of the tenant's storage usage, persist the result on
     * the tenant record (`storage_used_bytes`, `storage_calculated_at`) and
     * return the freshly computed StorageUsage.
     */
    public function refreshCache(Tenant $tenant): StorageUsage;
}
