<?php

namespace App\Contracts\Services;

use App\Models\Tenant;
use Illuminate\Support\Collection;

interface SubscriptionServiceInterface
{
    /**
     * Return the catalog of available subscription plans.
     *
     * Each entry is keyed by plan name and contains:
     * - name: human-readable label
     * - price_idr: monthly price in Indonesian Rupiah
     * - features: list of feature flags enabled by default for the plan
     *
     * @return array<string, array{name: string, price_idr: int, features: array<int, string>}>
     */
    public function plans(): array;

    /**
     * Change the tenant's subscription plan and apply the corresponding
     * feature defaults via FeatureFlagService::applyPlanDefaults.
     *
     * The tenant resolution + branding caches are invalidated so the next
     * read reflects the new plan.
     *
     * @throws \InvalidArgumentException if the plan name is not in the
     *                                   plan catalog.
     */
    public function setPlan(Tenant $tenant, string $plan): void;

    /**
     * Extend the tenant's `subscription_expires_at` by the given number of
     * days.
     *
     * If the current expiry is in the future, days are added to that future
     * date. If it is null or in the past, days are added to "now" so the
     * tenant always gains a full extension period.
     *
     * The tenant cache is invalidated after the change per Requirement 16.3.
     */
    public function extend(Tenant $tenant, int $days): void;

    /**
     * Return true when the tenant has an expiry date that is in the past.
     * A tenant with a null expiry is treated as never expiring.
     */
    public function isExpired(Tenant $tenant): bool;

    /**
     * Return true when the tenant's expiry falls within the next $days
     * (default 7) starting from "now". A tenant that is already expired is
     * NOT considered expiring soon.
     */
    public function isExpiringSoon(Tenant $tenant, int $days = 7): bool;

    /**
     * List all tenants whose subscription is expiring within the next
     * $withinDays (inclusive lower bound at "now"), ordered by
     * subscription_expires_at ascending.
     *
     * @return Collection<int, Tenant>
     */
    public function expiringList(int $withinDays = 7): Collection;
}
