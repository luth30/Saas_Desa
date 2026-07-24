<?php

namespace App\Services;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Contracts\Services\SubscriptionServiceInterface;
use App\Models\Tenant;
use App\Models\TenantDomain;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SubscriptionService implements SubscriptionServiceInterface
{
    /**
     * Catalog of subscription plans keyed by plan name. Each entry holds the
     * human-readable label, monthly price in Indonesian Rupiah, and the
     * default set of features applied when the plan is selected.
     *
     * The feature lists are derived from FeatureFlagService::PLAN_DEFAULTS
     * so the catalog stays consistent with the feature flag service which
     * is the source of truth for plan ↔ feature mapping.
     *
     * @var array<string, array{name: string, price_idr: int, features: array<int, string>}>
     */
    public const PLANS = [
        FeatureFlagService::PLAN_FREE => [
            'name' => 'Free',
            'price_idr' => 0,
            'features' => FeatureFlagService::PLAN_DEFAULTS[FeatureFlagService::PLAN_FREE],
        ],
        FeatureFlagService::PLAN_STARTER => [
            'name' => 'Starter',
            'price_idr' => 99_000,
            'features' => FeatureFlagService::PLAN_DEFAULTS[FeatureFlagService::PLAN_STARTER],
        ],
        FeatureFlagService::PLAN_ENTERPRISE => [
            'name' => 'Enterprise',
            'price_idr' => 499_000,
            'features' => FeatureFlagService::PLAN_DEFAULTS[FeatureFlagService::PLAN_ENTERPRISE],
        ],
    ];

    /**
     * Cache key prefix for tenant domain resolution. Mirrors the format used
     * by IdentifyTenant middleware and TenantObserver so we invalidate the
     * exact same entries when a plan or expiry changes.
     */
    private const DOMAIN_CACHE_PREFIX = 'tenant:domain:';

    public function __construct(
        private readonly FeatureFlagServiceInterface $featureFlags,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function plans(): array
    {
        return self::PLANS;
    }

    /**
     * {@inheritDoc}
     *
     * Persisting the plan and applying feature defaults runs in a single
     * transaction so a failure in either step leaves the tenant untouched.
     * After commit we invalidate the tenant resolution + branding caches
     * (Requirement 16.3 — cache cleared on subscription change).
     */
    public function setPlan(Tenant $tenant, string $plan): void
    {
        if (! array_key_exists($plan, self::PLANS)) {
            throw new \InvalidArgumentException("Unknown subscription plan: {$plan}");
        }

        DB::transaction(function () use ($tenant, $plan): void {
            $tenant->forceFill(['subscription_plan' => $plan])->save();

            // applyPlanDefaults persists features_enabled on its own; we
            // call it after the plan column has been updated so observers
            // see a consistent state.
            $this->featureFlags->applyPlanDefaults($tenant, $plan);
        });

        $this->invalidateTenantCache($tenant->fresh() ?? $tenant);
    }

    /**
     * {@inheritDoc}
     *
     * Extension is computed from `max(now, current_expires_at)` so a tenant
     * whose subscription has already lapsed gets a fresh window starting
     * today rather than backdating the new expiry into the past.
     */
    public function extend(Tenant $tenant, int $days): void
    {
        if ($days <= 0) {
            throw new \InvalidArgumentException('Extension days must be a positive integer.');
        }

        $now = CarbonImmutable::now();
        $current = $tenant->subscription_expires_at instanceof Carbon
            ? CarbonImmutable::instance($tenant->subscription_expires_at)
            : ($tenant->subscription_expires_at !== null
                ? CarbonImmutable::parse((string) $tenant->subscription_expires_at)
                : null);

        $base = ($current !== null && $current->greaterThan($now)) ? $current : $now;
        $newExpiry = $base->addDays($days);

        $tenant->forceFill(['subscription_expires_at' => $newExpiry])->save();

        $this->invalidateTenantCache($tenant->fresh() ?? $tenant);
    }

    /**
     * {@inheritDoc}
     */
    public function isExpired(Tenant $tenant): bool
    {
        $expiresAt = $tenant->subscription_expires_at;

        if ($expiresAt === null) {
            return false;
        }

        return Carbon::instance($expiresAt)->isPast();
    }

    /**
     * {@inheritDoc}
     *
     * "Expiring soon" excludes already-expired tenants — those are handled
     * by isExpired and surfaced in the UI with the "Expired" rose badge.
     */
    public function isExpiringSoon(Tenant $tenant, int $days = 7): bool
    {
        $expiresAt = $tenant->subscription_expires_at;

        if ($expiresAt === null) {
            return false;
        }

        $expiresAt = Carbon::instance($expiresAt);
        $now = Carbon::now();

        if ($expiresAt->lessThan($now)) {
            return false;
        }

        return $expiresAt->lessThanOrEqualTo($now->copy()->addDays($days));
    }

    /**
     * {@inheritDoc}
     */
    public function expiringList(int $withinDays = 7): Collection
    {
        $now = Carbon::now();
        $until = $now->copy()->addDays($withinDays);

        return Tenant::query()
            ->whereNotNull('subscription_expires_at')
            ->whereBetween('subscription_expires_at', [$now, $until])
            ->orderBy('subscription_expires_at')
            ->get();
    }

    /**
     * Invalidate caches associated with a tenant so subsequent reads reflect
     * the latest plan / expiry. We clear:
     * - the per-domain resolution cache for the primary domain
     * - the per-domain resolution cache for any custom domains
     * - the per-tenant branding cache used by TenantService
     */
    private function invalidateTenantCache(Tenant $tenant): void
    {
        if (! empty($tenant->domain)) {
            Cache::forget(self::DOMAIN_CACHE_PREFIX . strtolower($tenant->domain));
        }

        TenantDomain::where('tenant_id', $tenant->id)
            ->pluck('domain')
            ->filter()
            ->each(fn (string $domain) => Cache::forget(
                self::DOMAIN_CACHE_PREFIX . strtolower($domain)
            ));

        Cache::forget(sprintf(TenantService::BRANDING_CACHE_KEY, $tenant->id));
    }
}
