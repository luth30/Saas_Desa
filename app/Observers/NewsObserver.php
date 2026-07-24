<?php

namespace App\Observers;

use App\Livewire\AdminDesa\Dashboard;
use App\Models\News;
use Illuminate\Support\Facades\Cache;

/**
 * Invalidates dashboard stats and analytics caches when news records
 * are created, updated, or deleted (Requirement 26.7).
 */
class NewsObserver
{
    /**
     * Handle the News "saved" event (fires on both create and update).
     */
    public function saved(News $news): void
    {
        $this->invalidateCaches($news);
    }

    /**
     * Handle the News "deleted" event.
     */
    public function deleted(News $news): void
    {
        $this->invalidateCaches($news);
    }

    private function invalidateCaches(News $news): void
    {
        if ($news->tenant_id) {
            Dashboard::invalidateCache($news->tenant_id);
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

        // Invalidate all period-specific chart caches
        foreach (['7d', '30d', '90d', '1y'] as $period) {
            Cache::forget('analytics:chart:' . $period);
        }
    }
}
