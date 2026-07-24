<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\SubscriptionServiceInterface;
use App\Models\Tenant;
use App\Services\FeatureFlagService;
use App\Services\SubscriptionService;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super Admin → Langganan page (Requirements 16.1–16.5).
 *
 * Lists every tenant alongside its subscription plan and expiry, ordered
 * by expiry ascending so tenants nearing the end of their cycle surface
 * first. Tenants without an expiry (free / perpetual) sort last.
 *
 * Two actions are exposed:
 *
 *   - changePlan(tenantId, newPlan):   delegates to SubscriptionService::setPlan,
 *                                      which persists the new plan, applies
 *                                      feature flag defaults for that plan
 *                                      (Requirement 19.5), and invalidates
 *                                      the tenant's resolution + branding
 *                                      caches (Requirement 16.3).
 *   - extend(tenantId, days):          delegates to SubscriptionService::extend,
 *                                      pushing `subscription_expires_at`
 *                                      forward (or restarting from now when
 *                                      the tenant is already expired) and
 *                                      clearing the same caches.
 *
 * The companion Blade view renders status badges based on
 * SubscriptionService::isExpired / isExpiringSoon (Requirements 16.4, 16.5).
 */
#[Layout('layouts.super-admin', [
    'title' => 'Langganan',
    'breadcrumb' => 'Langganan Tenant',
    'subtitle' => 'Kelola paket dan masa berlaku langganan tiap desa',
    'breadcrumbIcon' => 'payments',
])]
class SubscriptionList extends Component
{
    use WithPagination, StandardPagination;

    /**
     * Tenant currently targeted by the action modals.
     */
    public ?int $editingTenantId = null;

    /**
     * Plan selected inside the change-plan modal. Bound via wire:model.
     */
    public string $newPlan = '';

    /**
     * Days entered inside the extend modal. Defaults to 30 because that's
     * the most common renewal window.
     */
    public int $extendDays = 30;

    /**
     * Open the change-plan modal pre-populated with the tenant's current
     * plan so the form starts from a sensible default.
     */
    public function startPlanChange(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        $this->editingTenantId = $tenant->id;
        $this->newPlan = $tenant->subscription_plan ?? FeatureFlagService::PLAN_FREE;
        $this->resetErrorBag();

        $this->dispatch('open-modal', 'change-plan');
    }

    /**
     * Open the extend modal with the default 30-day window.
     */
    public function startExtend(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        $this->editingTenantId = $tenant->id;
        $this->extendDays = 30;
        $this->resetErrorBag();

        $this->dispatch('open-modal', 'extend-subscription');
    }

    /**
     * Apply a new subscription plan to a tenant. Plan defaults from
     * FeatureFlagService are written by SubscriptionService::setPlan, and
     * the tenant resolution + branding caches are invalidated there too.
     */
    public function changePlan(int $tenantId, string $newPlan): void
    {
        $allowedPlans = array_keys(SubscriptionService::PLANS);

        $this->newPlan = $newPlan;

        $this->validate([
            'newPlan' => ['required', 'in:'.implode(',', $allowedPlans)],
        ], [
            'newPlan.in' => 'Paket langganan tidak dikenali.',
        ], ['newPlan' => 'paket langganan']);

        $tenant = Tenant::findOrFail($tenantId);

        app(SubscriptionServiceInterface::class)->setPlan($tenant, $newPlan);

        $this->editingTenantId = null;
        $this->newPlan = '';
        $this->dispatch('close-modal', 'change-plan');
    }

    /**
     * Extend a tenant's subscription by the requested number of days.
     */
    public function extend(int $tenantId, int $days): void
    {
        $this->extendDays = $days;

        $this->validate([
            'extendDays' => ['required', 'integer', 'min:1', 'max:3650'],
        ], [], ['extendDays' => 'durasi perpanjangan']);

        $tenant = Tenant::findOrFail($tenantId);

        app(SubscriptionServiceInterface::class)->extend($tenant, $days);

        $this->editingTenantId = null;
        $this->extendDays = 30;
        $this->dispatch('close-modal', 'extend-subscription');
    }

    public function render(SubscriptionServiceInterface $subscriptions): View
    {
        // Order: nearest expiry first, NULL expiry (no end date) last.
        // The IS NULL flag sorts ASC so 0 (has expiry) precedes 1 (null).
        $tenants = Tenant::query()
            ->orderByRaw('subscription_expires_at IS NULL ASC')
            ->orderBy('subscription_expires_at')
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.super-admin.subscription-list', [
            'tenants' => $tenants,
            'plans' => $subscriptions->plans(),
            'subscriptions' => $subscriptions,
        ]);
    }
}
