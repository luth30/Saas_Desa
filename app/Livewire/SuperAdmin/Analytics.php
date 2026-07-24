<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin → Analytics page.
 *
 * Platform-wide metrics with Chart.js line charts, period selector,
 * top 10 tenants by activity, and geographic distribution by provinsi.
 *
 * All aggregated metrics are cached for 15 minutes (Requirement 17.4, 26.5).
 */
#[Layout('layouts.super-admin', [
    'title' => 'Analytics',
    'breadcrumb' => 'Analytics Platform',
    'subtitle' => 'Metrik dan tren platform secara keseluruhan',
    'breadcrumbIcon' => 'analytics',
])]
class Analytics extends Component
{
    /**
     * Selected period for the time-series charts.
     */
    public string $period = '30d';

    /**
     * Valid period options.
     */
    public const PERIODS = ['7d', '30d', '90d', '1y'];

    public function setPeriod(string $period): void
    {
        if (in_array($period, self::PERIODS, true)) {
            $this->period = $period;
        }
    }

    public function render(): View
    {
        $cacheTtl = 900; // 15 minutes

        $metrics = Cache::remember(
            'analytics:metrics',
            $cacheTtl,
            fn () => $this->computeMetrics()
        );

        $chartData = Cache::remember(
            'analytics:chart:' . $this->period,
            $cacheTtl,
            fn () => $this->buildChartData()
        );

        $topTenants = Cache::remember(
            'analytics:top_tenants',
            $cacheTtl,
            fn () => $this->topTenantsByActivity()
        );

        $geoDistribution = Cache::remember(
            'analytics:geo_distribution',
            $cacheTtl,
            fn () => $this->geographicDistribution()
        );

        return view('livewire.super-admin.analytics', [
            'metrics' => $metrics,
            'chartData' => $chartData,
            'topTenants' => $topTenants,
            'geoDistribution' => $geoDistribution,
        ]);
    }

    /**
     * Compute aggregate platform metrics.
     */
    private function computeMetrics(): array
    {
        return [
            'total_tenants' => Tenant::query()->where('is_active', true)->count(),
            'total_users' => User::query()->where('role', '!=', 'super_admin')->count(),
            'total_reports' => Report::withoutTenantScope()->count(),
            'total_umkms' => Umkm::withoutTenantScope()->count(),
        ];
    }

    /**
     * Build time-series data for Chart.js line charts.
     *
     * Buckets: daily for 7d/30d, weekly for 90d, monthly for 1y.
     */
    private function buildChartData(): array
    {
        $now = CarbonImmutable::now();

        $days = match ($this->period) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365,
            default => 30,
        };

        $labels = [];
        $tenantSeries = [];
        $userSeries = [];
        $reportSeries = [];
        $umkmSeries = [];

        $startDate = $now->subDays($days)->startOfDay();

        if ($days <= 30) {
            // Daily buckets
            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->addDays($i);
                $endOfDay = $date->endOfDay();
                $labels[] = $date->format('d/m');
                $tenantSeries[] = Tenant::query()->where('created_at', '<=', $endOfDay)->where('is_active', true)->count();
                $userSeries[] = User::query()->where('role', '!=', 'super_admin')->where('created_at', '<=', $endOfDay)->count();
                $reportSeries[] = Report::withoutTenantScope()->where('created_at', '<=', $endOfDay)->count();
                $umkmSeries[] = Umkm::withoutTenantScope()->where('created_at', '<=', $endOfDay)->count();
            }
        } elseif ($days <= 90) {
            // Weekly buckets
            $weeks = (int) ceil($days / 7);
            for ($i = 0; $i < $weeks; $i++) {
                $date = $startDate->addWeeks($i);
                $endOfWeek = $date->endOfWeek();
                $labels[] = 'W' . $date->weekOfYear;
                $tenantSeries[] = Tenant::query()->where('created_at', '<=', $endOfWeek)->where('is_active', true)->count();
                $userSeries[] = User::query()->where('role', '!=', 'super_admin')->where('created_at', '<=', $endOfWeek)->count();
                $reportSeries[] = Report::withoutTenantScope()->where('created_at', '<=', $endOfWeek)->count();
                $umkmSeries[] = Umkm::withoutTenantScope()->where('created_at', '<=', $endOfWeek)->count();
            }
        } else {
            // Monthly buckets
            $months = 12;
            for ($i = 0; $i < $months; $i++) {
                $date = $now->subMonths($months - 1 - $i)->startOfMonth();
                $endOfMonth = $date->endOfMonth();
                $labels[] = $date->translatedFormat('M');
                $tenantSeries[] = Tenant::query()->where('created_at', '<=', $endOfMonth)->where('is_active', true)->count();
                $userSeries[] = User::query()->where('role', '!=', 'super_admin')->where('created_at', '<=', $endOfMonth)->count();
                $reportSeries[] = Report::withoutTenantScope()->where('created_at', '<=', $endOfMonth)->count();
                $umkmSeries[] = Umkm::withoutTenantScope()->where('created_at', '<=', $endOfMonth)->count();
            }
        }

        return [
            'labels' => $labels,
            'tenants' => $tenantSeries,
            'users' => $userSeries,
            'reports' => $reportSeries,
            'umkms' => $umkmSeries,
        ];
    }

    /**
     * Top 10 tenants by activity (reports + umkms + users count).
     */
    private function topTenantsByActivity(): array
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->get();

        $userCounts = DB::table('users')
            ->where('role', '!=', 'super_admin')
            ->select('tenant_id', DB::raw('COUNT(*) as count'))
            ->groupBy('tenant_id')
            ->pluck('count', 'tenant_id')
            ->toArray();

        $reportCounts = DB::table('reports')
            ->select('tenant_id', DB::raw('COUNT(*) as count'))
            ->groupBy('tenant_id')
            ->pluck('count', 'tenant_id')
            ->toArray();

        $umkmCounts = DB::table('umkms')
            ->select('tenant_id', DB::raw('COUNT(*) as count'))
            ->groupBy('tenant_id')
            ->pluck('count', 'tenant_id')
            ->toArray();

        return $tenants->map(function ($tenant) use ($userCounts, $reportCounts, $umkmCounts) {
            $users = $userCounts[$tenant->id] ?? 0;
            $reports = $reportCounts[$tenant->id] ?? 0;
            $umkms = $umkmCounts[$tenant->id] ?? 0;
            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'provinsi' => $tenant->provinsi,
                'kabupaten' => $tenant->kabupaten,
                'users' => $users,
                'reports' => $reports,
                'umkms' => $umkms,
                'activity_score' => $reports + $umkms + $users,
            ];
        })->sortByDesc('activity_score')->take(10)->values()->toArray();
    }

    /**
     * Geographic distribution of tenants by provinsi.
     */
    private function geographicDistribution(): array
    {
        return Tenant::query()
            ->where('is_active', true)
            ->whereNotNull('provinsi')
            ->select('provinsi', DB::raw('COUNT(*) as count'))
            ->groupBy('provinsi')
            ->orderByDesc('count')
            ->limit(15)
            ->get()
            ->map(fn ($row) => [
                'provinsi' => $row->provinsi,
                'count' => (int) $row->count,
            ])
            ->toArray();
    }
}
