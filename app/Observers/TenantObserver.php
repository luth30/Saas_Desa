<?php

namespace App\Observers;

use App\Livewire\AdminDesa\Dashboard;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Services\TenantService;
use Illuminate\Support\Facades\Cache;

class TenantObserver
{
    /**
     * Cache key prefix for tenant domain resolution.
     * Must match the prefix used in IdentifyTenant middleware.
     */
    private const CACHE_PREFIX = 'tenant:domain:';

    /**
     * Handle the Tenant "updated" event.
     *
     * Invalidates the domain cache for both the current and (if changed) the
     * previous domain so that the next request resolves the tenant fresh
     * from the database. Also invalidates branding and dashboard caches
     * when relevant fields change (Requirement 26.7).
     */
    public function updated(Tenant $tenant): void
    {
        // If the domain itself changed, forget the OLD domain's cache key too
        if ($tenant->wasChanged('domain')) {
            $originalDomain = $tenant->getOriginal('domain');
            if (! empty($originalDomain)) {
                $this->forgetDomainCache($originalDomain);
            }
        }

        $this->forgetDomainCache($tenant->domain);

        // Also forget any cache for the tenant's additional custom domains so
        // that updates (e.g. is_active toggle) propagate to all hostnames
        // associated with this tenant.
        $this->forgetTenantDomainCaches($tenant);

        // Invalidate branding cache when branding-related fields change
        $brandingFields = [
            'logo', 'primary_color', 'secondary_color',
            'hero_title', 'hero_video', 'navbar_config', 'name',
        ];

        if ($tenant->wasChanged($brandingFields)) {
            $this->forgetBrandingCache($tenant);
        }

        // Invalidate dashboard stats cache for this tenant
        Dashboard::invalidateCache($tenant->id);

        // Invalidate analytics caches (tenant count/status may have changed)
        $this->invalidateAnalyticsCache();
    }

    /**
     * Handle the Tenant "deleted" event.
     */
    public function deleted(Tenant $tenant): void
    {
        if (! empty($tenant->domain)) {
            $this->forgetDomainCache($tenant->domain);
        }

        $this->forgetTenantDomainCaches($tenant);
        $this->forgetBrandingCache($tenant);

        Dashboard::invalidateCache($tenant->id);
        $this->invalidateAnalyticsCache();
    }

    /**
     * Handle the Tenant "saved" event.
     *
     * On create + update Laravel will fire `saved`; we only need to invalidate
     * on actual changes, which `updated` already covers. We still hook
     * `saved` to handle the "restored" / mass-assignment edge cases
     * conservatively without double-invalidating on creates (a fresh
     * tenant has no cached entry yet).
     */
    public function saved(Tenant $tenant): void
    {
        // Only invalidate when this is not a brand-new record; for new
        // records, no cache entry can exist yet.
        if ($tenant->wasRecentlyCreated) {
            // New tenant — invalidate analytics so the count updates
            $this->invalidateAnalyticsCache();
            return;
        }

        // The `updated` handler already invalidates the right keys on a
        // genuine update, so this is intentionally a no-op fall-through.
        // Kept here for clarity that we considered the saved event.
    }

    /**
     * Forget the domain cache entry, matching the lowercase key format used
     * by IdentifyTenant middleware.
     */
    private function forgetDomainCache(string $domain): void
    {
        Cache::forget(self::CACHE_PREFIX . strtolower($domain));
    }

    /**
     * Forget cache entries for any custom domains attached to this tenant
     * via the tenant_domains table.
     */
    private function forgetTenantDomainCaches(Tenant $tenant): void
    {
        TenantDomain::where('tenant_id', $tenant->id)
            ->pluck('domain')
            ->filter()
            ->each(fn (string $domain) => $this->forgetDomainCache($domain));
    }

    /**
     * Forget the per-tenant branding cache so the next read recomputes
     * from the persisted record (Requirement 26.2, 26.7).
     */
    private function forgetBrandingCache(Tenant $tenant): void
    {
        Cache::forget(sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id));
    }

    /**
     * Invalidate platform-wide analytics caches (Requirement 26.5, 26.7).
     */
    private function invalidateAnalyticsCache(): void
    {
        Cache::forget('analytics:metrics');
        Cache::forget('analytics:top_tenants');
        Cache::forget('analytics:geo_distribution');

        foreach (['7d', '30d', '90d', '1y'] as $period) {
            Cache::forget('analytics:chart:' . $period);
        }
    }
}
