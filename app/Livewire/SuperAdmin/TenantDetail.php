<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\StorageMonitorInterface;
use App\Contracts\Services\TenantServiceInterface;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\FeatureFlagService;
use Livewire\Component;

/**
 * Tenant Desa detail page (Requirements 14.4, 14.5).
 *
 * Aggregates everything a Super_Admin needs to inspect or edit one tenant:
 *
 *  - Overview cards (population, UMKM, reports, news, storage usage)
 *  - Recent activity feed (last 10 SystemLog entries scoped to the tenant)
 *  - Admin desa users list
 *  - Tabs (branding / domain / subscription / features) for downstream
 *    edit screens
 *
 * Activate/deactivate actions delegate to TenantService so the branding
 * cache (and via TenantObserver the domain cache) are invalidated within
 * 5 seconds of the toggle (Requirement 14.5).
 */
class TenantDetail extends Component
{
    public Tenant $tenant;

    /** Active tab: branding | domain | subscription | features. */
    public string $activeTab = 'branding';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Switch between detail tabs. Validated against an allow-list to avoid
     * arbitrary value injection from the wire payload.
     */
    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['branding', 'domain', 'subscription', 'features'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    /**
     * Toggle the tenant `is_active` flag. The TenantService handles persistence
     * + branding cache invalidation, and the TenantObserver fires on the
     * resulting Eloquent `updated` event to invalidate the domain resolution
     * cache so request middleware sees the new value within 5 seconds.
     */
    public function toggleActive(TenantServiceInterface $tenantService): void
    {
        if ($this->tenant->is_active) {
            $tenantService->deactivate($this->tenant);
            session()->flash('status', "Desa {$this->tenant->name} dinonaktifkan.");
        } else {
            $tenantService->activate($this->tenant);
            session()->flash('status', "Desa {$this->tenant->name} diaktifkan kembali.");
        }

        $this->tenant->refresh();
    }

    public function render(TenantServiceInterface $tenantService, StorageMonitorInterface $storageMonitor)
    {
        $statistics = $tenantService->getStatistics($this->tenant);
        $storage = $storageMonitor->tenantUsage($this->tenant);

        $adminUsers = User::query()
            ->where('tenant_id', $this->tenant->id)
            ->where('role', AuthService::ROLE_ADMIN_DESA)
            ->orderBy('name')
            ->get();

        $recentActivity = SystemLog::query()
            ->where('tenant_id', $this->tenant->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $features = FeatureFlagService::FEATURES;
        $enabledFeatures = is_array($this->tenant->features_enabled)
            ? $this->tenant->features_enabled
            : [];

        return view('livewire.super-admin.tenant-detail', [
            'statistics' => $statistics,
            'storage' => $storage,
            'adminUsers' => $adminUsers,
            'recentActivity' => $recentActivity,
            'features' => $features,
            'enabledFeatures' => $enabledFeatures,
        ])->layout('layouts.super-admin', [
            'title' => $this->tenant->name,
            'breadcrumb' => $this->tenant->name,
            'subtitle' => $this->tenant->domain,
            'breadcrumbIcon' => 'storefront',
        ]);
    }
}
