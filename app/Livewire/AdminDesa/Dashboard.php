<?php

namespace App\Livewire\AdminDesa;

use App\Models\News;
use App\Models\Report;
use App\Models\Umkm;
use App\Models\VillageStatistic;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin-desa', [
    'title' => 'Dashboard',
    'breadcrumb' => 'Dashboard',
    'subtitle' => 'Ringkasan Data Desa',
    'breadcrumbIcon' => 'dashboard',
])]
class Dashboard extends Component
{
    /**
     * Cache TTL for dashboard statistics in seconds (15 minutes per Requirement 26.3).
     */
    public const STATS_CACHE_TTL = 900;

    /**
     * Cache key format for per-tenant dashboard statistics.
     */
    public const STATS_CACHE_KEY = 'tenant:%d:dashboard:stats';

    /**
     * Cache key format for per-tenant recent reports.
     */
    public const RECENT_REPORTS_CACHE_KEY = 'tenant:%d:dashboard:recent_reports';

    public array $stats = [];
    public array $recentReports = [];

    public function mount(): void
    {
        $this->loadStats();
        $this->loadRecentReports();
    }

    public function loadStats(): void
    {
        $tenant = currentTenant();
        $cacheKey = sprintf(self::STATS_CACHE_KEY, $tenant->id);

        $this->stats = Cache::remember($cacheKey, self::STATS_CACHE_TTL, function () use ($tenant): array {
            $population = VillageStatistic::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->orderByDesc('year')
                ->first();

            $totalUmkm = Umkm::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->count();

            $pendingReports = Report::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'pending')
                ->count();

            $totalNews = News::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->count();

            return [
                'population' => [
                    'label' => 'Total Penduduk',
                    'value' => $population?->total_population ?? 0,
                    'icon' => 'groups',
                    'color' => 'blue',
                ],
                'umkm' => [
                    'label' => 'Total UMKM',
                    'value' => $totalUmkm,
                    'icon' => 'storefront',
                    'color' => 'amber',
                ],
                'reports' => [
                    'label' => 'Laporan Pending',
                    'value' => $pendingReports,
                    'icon' => 'report',
                    'color' => 'rose',
                ],
                'news' => [
                    'label' => 'Total Berita',
                    'value' => $totalNews,
                    'icon' => 'newspaper',
                    'color' => 'emerald',
                ],
            ];
        });
    }

    public function loadRecentReports(): void
    {
        $tenant = currentTenant();
        $cacheKey = sprintf(self::RECENT_REPORTS_CACHE_KEY, $tenant->id);

        $this->recentReports = Cache::remember($cacheKey, self::STATS_CACHE_TTL, function () use ($tenant): array {
            $reports = Report::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->with('reporter')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            return $reports->map(function ($report) {
                return [
                    'id' => $report->id,
                    'title' => $report->title,
                    'category' => $report->category,
                    'status' => $report->status,
                    'reporter_name' => $report->reporter?->name ?? '-',
                    'created_at' => $report->created_at->diffForHumans(),
                ];
            })->toArray();
        });
    }

    /**
     * Invalidate dashboard caches for a specific tenant.
     *
     * Called by model observers when dashboard-affecting records change.
     */
    public static function invalidateCache(int $tenantId): void
    {
        Cache::forget(sprintf(self::STATS_CACHE_KEY, $tenantId));
        Cache::forget(sprintf(self::RECENT_REPORTS_CACHE_KEY, $tenantId));
    }

    public function render(): View
    {
        return view('livewire.admin-desa.dashboard');
    }
}
