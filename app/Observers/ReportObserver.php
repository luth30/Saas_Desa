<?php

namespace App\Observers;

use App\Livewire\AdminDesa\Dashboard;
use App\Models\Report;
use Illuminate\Support\Facades\Cache;

/**
 * Invalidates dashboard stats and analytics caches when report records
 * are created, updated, or deleted (Requirement 26.7).
 */
class ReportObserver
{
    /**
     * Handle the Report "saved" event (fires on both create and update).
     */
    public function saved(Report $report): void
    {
        $this->invalidateCaches($report);
    }

    /**
     * Handle the Report "deleted" event.
     */
    public function deleted(Report $report): void
    {
        $this->invalidateCaches($report);
    }

    private function invalidateCaches(Report $report): void
    {
        if ($report->tenant_id) {
            Dashboard::invalidateCache($report->tenant_id);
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
