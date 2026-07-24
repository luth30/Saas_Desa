<?php

namespace App\Observers;

use App\Livewire\AdminDesa\Dashboard;
use App\Models\Umkm;
use Illuminate\Support\Facades\Cache;

/**
 * Invalidates dashboard stats and analytics caches when UMKM records
 * are created, updated, or deleted (Requirement 26.7).
 */
class UmkmObserver
{
    /**
     * Handle the Umkm "saved" event (fires on both create and update).
     */
    public function saved(Umkm $umkm): void
    {
        $this->invalidateCaches($umkm);
    }

    /**
     * Handle the Umkm "deleted" event.
     */
    public function deleted(Umkm $umkm): void
    {
        $this->invalidateCaches($umkm);
    }

    private function invalidateCaches(Umkm $umkm): void
    {
        if ($umkm->tenant_id) {
            Dashboard::invalidateCache($umkm->tenant_id);
        }

        // Invalidate platform-wide analytics aggregates
        $this->invalidateAnalyticsCache();
    }

    /**
     * Invalidate analytics cache entries so platform-wide metrics
     * reflect the latest data on next access.
     */
    private function invalidateAnalyticsCache(): void
    {
        Cache::forget('analytics:metrics');
        Cache::forget('analytics:top_tenants');

        foreach (['7d', '30d', '90d', '1y'] as $period) {
            Cache::forget('analytics:chart:' . $period);
        }
    }
}
