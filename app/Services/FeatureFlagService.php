<?php

namespace App\Services;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Models\Tenant;
use Illuminate\Support\Collection;

class FeatureFlagService implements FeatureFlagServiceInterface
{
    /**
     * Catalog of every feature supported by the platform.
     *
     * @var array<int, string>
     */
    public const FEATURES = [
        'chatbot',
        'marketplace_umkm',
        'advanced_analytics',
        'custom_domain',
        'white_label_branding',
        'api_access',
    ];

    /**
     * Subscription plans recognized by the feature flag service.
     */
    public const PLAN_FREE = 'free';
    public const PLAN_STARTER = 'starter';
    public const PLAN_ENTERPRISE = 'enterprise';

    /**
     * Default feature sets per subscription plan.
     *
     * - free:       chatbot only
     * - starter:    chatbot, marketplace_umkm, advanced_analytics
     * - enterprise: every feature in the catalog
     *
     * @var array<string, array<int, string>>
     */
    public const PLAN_DEFAULTS = [
        self::PLAN_FREE => [
            'chatbot',
        ],
        self::PLAN_STARTER => [
            'chatbot',
            'marketplace_umkm',
            'advanced_analytics',
        ],
        self::PLAN_ENTERPRISE => self::FEATURES,
    ];

    /**
     * {@inheritDoc}
     */
    public function isEnabled(Tenant $tenant, string $feature): bool
    {
        $flags = $tenant->features_enabled;

        if (! is_array($flags)) {
            return false;
        }

        return array_key_exists($feature, $flags) && $flags[$feature] === true;
    }

    /**
     * {@inheritDoc}
     */
    public function enable(Tenant $tenant, string $feature): void
    {
        $this->setFeature($tenant, $feature, true);
    }

    /**
     * {@inheritDoc}
     */
    public function disable(Tenant $tenant, string $feature): void
    {
        $this->setFeature($tenant, $feature, false);
    }

    /**
     * {@inheritDoc}
     */
    public function applyPlanDefaults(Tenant $tenant, string $plan): void
    {
        if (! array_key_exists($plan, self::PLAN_DEFAULTS)) {
            throw new \InvalidArgumentException("Unknown subscription plan: {$plan}");
        }

        $defaults = self::PLAN_DEFAULTS[$plan];

        $flags = [];
        foreach ($defaults as $feature) {
            $flags[$feature] = true;
        }

        $tenant->forceFill(['features_enabled' => $flags])->save();
    }

    /**
     * {@inheritDoc}
     */
    public function listFeatures(): array
    {
        return self::FEATURES;
    }

    /**
     * {@inheritDoc}
     *
     * @return Collection<int, array{tenant: Tenant, features: array<string, bool>}>
     */
    public function matrix(): Collection
    {
        return Tenant::query()
            ->orderBy('name')
            ->get()
            ->map(function (Tenant $tenant): array {
                $features = [];
                foreach (self::FEATURES as $feature) {
                    $features[$feature] = $this->isEnabled($tenant, $feature);
                }

                return [
                    'tenant' => $tenant,
                    'features' => $features,
                ];
            })
            ->values();
    }

    /**
     * Persist a feature flag change for the tenant.
     */
    private function setFeature(Tenant $tenant, string $feature, bool $value): void
    {
        $flags = is_array($tenant->features_enabled) ? $tenant->features_enabled : [];
        $flags[$feature] = $value;

        $tenant->forceFill(['features_enabled' => $flags])->save();
    }
}
