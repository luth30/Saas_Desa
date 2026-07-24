<?php

namespace App\Observers;

use App\Models\TenantDomain;
use Illuminate\Support\Facades\Cache;

class TenantDomainObserver
{
    /**
     * Cache key prefix for tenant domain resolution.
     * Must match the prefix used in IdentifyTenant middleware.
     */
    private const CACHE_PREFIX = 'tenant:domain:';

    /**
     * Handle the TenantDomain "updated" event.
     *
     * Invalidates the domain cache for both the current and (if changed) the
     * previous domain.
     */
    public function updated(TenantDomain $domain): void
    {
        if ($domain->wasChanged('domain')) {
            $originalDomain = $domain->getOriginal('domain');
            if (! empty($originalDomain)) {
                $this->forgetDomainCache($originalDomain);
            }
        }

        if (! empty($domain->domain)) {
            $this->forgetDomainCache($domain->domain);
        }
    }

    /**
     * Handle the TenantDomain "deleted" event.
     */
    public function deleted(TenantDomain $domain): void
    {
        if (! empty($domain->domain)) {
            $this->forgetDomainCache($domain->domain);
        }
    }

    /**
     * Forget the domain cache entry, matching the lowercase key format used
     * by IdentifyTenant middleware.
     */
    private function forgetDomainCache(string $domain): void
    {
        Cache::forget(self::CACHE_PREFIX . strtolower($domain));
    }
}
