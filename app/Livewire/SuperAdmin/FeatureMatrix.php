<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\FeatureFlagServiceInterface;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin "Manajemen Fitur" page (Requirement 19.1, 19.2, 19.3).
 *
 * Renders a tenants × features matrix with a toggle in each cell. Toggles
 * delegate to the FeatureFlagService, which persists the change to the
 * tenant's `features_enabled` JSON column. The TenantObserver (registered
 * in AppServiceProvider) invalidates the per-domain resolution cache as
 * soon as the tenant model is saved, so feature changes propagate to the
 * public-facing tenant resolver within the next request cycle.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Manajemen Fitur',
    'breadcrumb' => 'Manajemen Fitur',
    'subtitle' => 'Toggle fitur per tenant',
    'breadcrumbIcon' => 'extension',
])]
class FeatureMatrix extends Component
{
    /**
     * Catalog of plan defaults rendered in the matrix header so operators can
     * see at a glance which features ship with each subscription plan.
     *
     * @return array<string, array<int, string>>
     */
    public function planDefaults(): array
    {
        return \App\Services\FeatureFlagService::PLAN_DEFAULTS;
    }

    /**
     * Toggle the feature for the given tenant. Reads the current state via
     * FeatureFlagService::isEnabled() and flips it via enable/disable, which
     * each rewrite the `features_enabled` JSON column. The observer attached
     * to Tenant invalidates the domain cache on save, satisfying Requirement
     * 19.3 ("invalidate the tenant cache").
     */
    public function toggle(int $tenantId, string $feature): void
    {
        $service = app(FeatureFlagServiceInterface::class);

        // Defensively reject unknown feature keys so the UI cannot persist a
        // typo into the JSON column.
        if (! in_array($feature, $service->listFeatures(), true)) {
            return;
        }

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            return;
        }

        if ($service->isEnabled($tenant, $feature)) {
            $service->disable($tenant, $feature);
        } else {
            $service->enable($tenant, $feature);
        }
    }

    public function render(): View
    {
        $service = app(FeatureFlagServiceInterface::class);

        return view('livewire.super-admin.feature-matrix', [
            'features' => $service->listFeatures(),
            'matrix' => $service->matrix(),
            'planDefaults' => $this->planDefaults(),
        ]);
    }
}
