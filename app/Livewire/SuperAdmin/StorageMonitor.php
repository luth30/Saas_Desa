<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\StorageMonitorInterface;
use App\Models\Tenant;
use App\Services\StorageMonitor as StorageMonitorService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin → "Monitoring Storage" page (Requirements 20.1, 20.4, 20.6).
 *
 * Renders platform-wide storage metrics:
 *   - Total bytes used across every tenant
 *   - Total bytes allocated (sum of quotas)
 *   - Overall percentage used
 *
 * Below the headline metrics a horizontal bar chart lists the top 20
 * tenants by storage consumption (Requirement 20.1). Each row shows the
 * tenant name, its bytes used / quota, a percentage bar, and a status
 * badge. Tenants whose usage is at or above the 80% warn threshold get
 * an amber "Warning" badge (Requirement 20.4); tenants at or above 100%
 * get a rose "Exceeded" badge.
 *
 * Clicking "Lihat Detail" on any row triggers `viewBreakdown($tenantId)`
 * which loads the per-category breakdown (reports, news_images, gallery,
 * umkm, branding, other) via StorageMonitor::breakdown() and opens the
 * detail modal (Requirement 20.6).
 *
 * The component intentionally injects the interface (not the concrete
 * class) so tests can swap in a fake implementation without touching the
 * filesystem.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Monitoring Storage',
    'breadcrumb' => 'Monitoring Storage',
    'subtitle' => 'Penggunaan storage platform per tenant',
    'breadcrumbIcon' => 'storage',
])]
class StorageMonitor extends Component
{
    /**
     * Tenant currently expanded in the breakdown modal. `null` means the
     * modal is closed. Held as a public property so Livewire can re-render
     * the modal contents and the close action stays idempotent.
     */
    public ?int $expandedTenantId = null;

    /**
     * Per-category breakdown for the expanded tenant, keyed by category
     * name with byte totals as values:
     *   ['reports' => int, 'news_images' => int, 'gallery' => int,
     *    'umkm' => int, 'branding' => int, 'other' => int]
     *
     * Populated lazily by `viewBreakdown()` so the platform list does not
     * pay the breakdown scan cost for tenants the operator never opens.
     *
     * @var array<string, int>
     */
    public array $breakdown = [];

    /**
     * Open the per-tenant breakdown modal (Requirement 20.6).
     *
     * Loads the category breakdown for the given tenant via the storage
     * monitor service, sets `expandedTenantId` so the view can render the
     * tenant header, and dispatches the Alpine open-modal event consumed
     * by the <x-modal name="storage-breakdown"> in the Blade view.
     */
    public function viewBreakdown(int $tenantId): void
    {
        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            return;
        }

        $this->expandedTenantId = $tenant->id;
        $this->breakdown = app(StorageMonitorInterface::class)->breakdown($tenant);

        $this->dispatch('open-modal', 'storage-breakdown');
    }

    /**
     * Close the breakdown modal and reset transient state so reopening
     * for a different tenant does not flash stale numbers.
     */
    public function closeBreakdown(): void
    {
        $this->expandedTenantId = null;
        $this->breakdown = [];

        $this->dispatch('close-modal', 'storage-breakdown');
    }

    public function render(StorageMonitorInterface $monitor): View
    {
        $platform = $monitor->platformUsage();

        $totalUsed = (int) ($platform['total_used'] ?? 0);
        $totalAllocated = (int) ($platform['total_allocated'] ?? 0);

        // Guard against the divide-by-zero case (no tenants registered).
        $platformPercentage = $totalAllocated > 0
            ? round(($totalUsed / $totalAllocated) * 100, 2)
            : 0.0;

        // The expanded tenant model is reloaded so the modal header always
        // shows the current name/plan rather than relying on stale snapshot
        // data from `platformUsage()`.
        $expandedTenant = $this->expandedTenantId !== null
            ? Tenant::find($this->expandedTenantId)
            : null;

        return view('livewire.super-admin.storage-monitor', [
            'totalUsed' => $totalUsed,
            'totalAllocated' => $totalAllocated,
            'platformPercentage' => $platformPercentage,
            'topTenants' => $platform['top_tenants'] ?? [],
            'warnThreshold' => StorageMonitorService::WARN_THRESHOLD * 100,
            'expandedTenant' => $expandedTenant,
            'breakdown' => $this->breakdown,
            'breakdownCategories' => $this->categoryLabels(),
        ]);
    }

    /**
     * Human-readable labels for each breakdown category. The keys must
     * line up with `StorageMonitor::BREAKDOWN_CATEGORIES` plus the
     * synthetic "other" bucket.
     *
     * @return array<string, array{label: string, icon: string}>
     */
    private function categoryLabels(): array
    {
        return [
            'reports' => ['label' => 'Laporan Warga', 'icon' => 'flag'],
            'news_images' => ['label' => 'Gambar Berita', 'icon' => 'image'],
            'gallery' => ['label' => 'Galeri', 'icon' => 'photo_library'],
            'umkm' => ['label' => 'UMKM', 'icon' => 'storefront'],
            'branding' => ['label' => 'Branding', 'icon' => 'palette'],
            'other' => ['label' => 'Lainnya', 'icon' => 'folder'],
        ];
    }
}
