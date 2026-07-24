<?php

namespace App\Contracts\Services;

use App\Models\Tenant;
use Illuminate\Support\Collection;

interface FeatureFlagServiceInterface
{
    /**
     * Determine whether the given feature is enabled for the tenant.
     *
     * Returns true only when the feature key is present in the tenant's
     * `features_enabled` JSON column with the boolean value `true`.
     */
    public function isEnabled(Tenant $tenant, string $feature): bool;

    /**
     * Enable a feature for the given tenant by merging the feature into the
     * `features_enabled` JSON column.
     */
    public function enable(Tenant $tenant, string $feature): void;

    /**
     * Disable a feature for the given tenant by setting its key to `false`
     * within the `features_enabled` JSON column.
     */
    public function disable(Tenant $tenant, string $feature): void;

    /**
     * Replace the tenant's `features_enabled` column with the default set of
     * features for the given subscription plan.
     */
    public function applyPlanDefaults(Tenant $tenant, string $plan): void;

    /**
     * Return the catalog of all available features supported by the platform.
     *
     * @return array<int, string>
     */
    public function listFeatures(): array;

    /**
     * Build a matrix of every tenant against every feature for the Super
     * Admin "Manajemen Fitur" UI.
     *
     * Each row contains:
     * - tenant: Tenant model
     * - features: array<string, bool> keyed by feature name
     *
     * @return Collection<int, array{tenant: Tenant, features: array<string, bool>}>
     */
    public function matrix(): Collection;
}
