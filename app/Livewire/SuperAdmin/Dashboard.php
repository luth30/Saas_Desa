<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Contracts\Services\StorageMonitorInterface;
use App\Models\Report;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\User;
use App\Services\AuthService;
use App\Services\BroadcastService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin Dashboard Livewire component (Requirements 13.1–13.8).
 *
 * Renders the 6-card statistics grid at the top of the Super Admin console
 * dashboard plus the supporting panels and feeds:
 *
 *   1. Total Desa Aktif      — count of active tenants
 *   2. Total Pengguna        — count of users (excluding super admins)
 *   3. Laporan Warga         — count of citizen reports
 *   4. Total UMKM            — count of UMKMs
 *   5. Pengunjung/Bulan      — sum of news views in the current calendar month
 *   6. Penggunaan Storage    — platform-wide storage usage with % capacity
 *
 * Each card carries a value, a trend indicator (% change vs the previous
 * month with up/down/neutral arrow), and a themed Material Symbols icon.
 *
 * The storage card receives special treatment when usage exceeds 80% of
 * platform capacity: rose styling, a progress bar fill, and a pulsing badge
 * (Requirement 13.2).
 *
 * The view uses `wire:poll.30s` on the stats grid so the figures auto-refresh
 * every 30 seconds without requiring a full page reload (Requirement 13.8).
 *
 * Below the stats grid, Requirements 13.3 through 13.7 are realised by:
 * - "Pertumbuhan & Traffic" line chart with Minggu/Bulan/Tahun toggle
 *   (data computed by {@see growthData()}).
 * - "Kesehatan Sistem" panel with CPU / Memory / I/O bars and a global
 *   NORMAL / WARNING / CRITICAL badge (data from {@see systemHealth()}).
 * - "Siaran Cepat" textarea + button which composes a draft broadcast and
 *   queues it for delivery via {@see quickBroadcast()}.
 * - "Tenant Terbaru" table fed by {@see recentTenants()}.
 * - "Umpan Aktivitas" feed fed by {@see activityFeed()}.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Dashboard',
    'breadcrumb' => 'Dashboard Etam',
    'subtitle' => 'Ringkasan Sistem',
    'breadcrumbIcon' => 'dashboard',
])]
class Dashboard extends Component
{
    /**
     * Threshold (fraction of platform capacity) above which the storage
     * card switches to the warning/critical visual treatment. Mirrors
     * StorageMonitor::WARN_THRESHOLD so the UI and backend agree.
     */
    public const STORAGE_WARN_THRESHOLD = 0.80;

    /**
     * Supported period values for the "Pertumbuhan & Traffic" chart toggle
     * (Requirement 13.3).
     */
    public const PERIOD_MINGGU = 'minggu';
    public const PERIOD_BULAN = 'bulan';
    public const PERIOD_TAHUN = 'tahun';

    /**
     * @var array<int, string>
     */
    public const PERIODS = [
        self::PERIOD_MINGGU,
        self::PERIOD_BULAN,
        self::PERIOD_TAHUN,
    ];

    /**
     * Thresholds (percent) at which the system-health metrics flip from
     * normal → warning → critical (Requirement 13.4). Tuned so a healthy
     * dev box stays in the green band.
     */
    public const HEALTH_WARN_PERCENT = 70.0;
    public const HEALTH_CRITICAL_PERCENT = 90.0;

    /**
     * Number of recent tenants surfaced in the "Tenant Terbaru" table
     * (Requirement 13.6).
     */
    public const RECENT_TENANTS_LIMIT = 5;

    /**
     * Number of system log events surfaced in the "Umpan Aktivitas" feed
     * (Requirement 13.7).
     */
    public const ACTIVITY_FEED_LIMIT = 10;

    /**
     * Computed statistics for the 6-card grid. Refreshed on mount and on
     * every poll cycle. Keyed by metric name so the view can render each
     * card explicitly (rather than via a generic loop) and the storage
     * card can apply its special treatment.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $stats = [];

    /**
     * Currently selected period for the "Pertumbuhan & Traffic" chart
     * (one of {@see self::PERIODS}). Defaults to "bulan" to match the
     * UI reference in `Dashboard Utama Super Admin/code.html`.
     */
    public string $period = self::PERIOD_BULAN;

    /**
     * Title for the broadcast composed via the "Siaran Cepat" panel.
     * Required because Broadcast::title is non-nullable; the view derives
     * it from the first words of the message before submission.
     */
    public string $broadcastTitle = '';

    /**
     * Body of the broadcast composed via the "Siaran Cepat" panel
     * (Requirement 13.5).
     */
    public string $broadcastContent = '';

    /**
     * Validation rules for the quick-broadcast form.
     */
    protected function rules(): array
    {
        return [
            'broadcastContent' => ['required', 'string', 'min:5', 'max:5000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'broadcastContent.required' => 'Pengumuman tidak boleh kosong.',
            'broadcastContent.min' => 'Pengumuman terlalu pendek (minimal 5 karakter).',
            'broadcastContent.max' => 'Pengumuman terlalu panjang (maksimal 5000 karakter).',
        ];
    }

    /**
     * Load statistics on initial render. Polling will call `loadStats()`
     * directly via `wire:poll`.
     */
    public function mount(): void
    {
        $this->loadStats();
    }

    /**
     * Recompute every metric from scratch. Called on mount and every
     * 30 seconds via `wire:poll.30s`. Each metric is computed in
     * isolation so a slow query on one card never starves the rest.
     */
    public function loadStats(): void
    {
        $this->stats = [
            'desa_aktif' => $this->statDesaAktif(),
            'pengguna' => $this->statPengguna(),
            'laporan' => $this->statLaporan(),
            'umkm' => $this->statUmkm(),
            'pengunjung' => $this->statPengunjung(),
            'storage' => $this->statStorage(),
        ];
    }

    /**
     * Switch the active "Pertumbuhan & Traffic" period (Requirement 13.3).
     *
     * Bound to the toggle buttons in the chart panel. Unknown values are
     * silently ignored — the toggle UI only emits the three known keys.
     */
    public function setPeriod(string $period): void
    {
        if (! in_array($period, self::PERIODS, true)) {
            return;
        }

        $this->period = $period;
    }

    /**
     * Compose and queue a broadcast from the "Siaran Cepat" panel
     * (Requirement 13.5). The composed broadcast targets every tenant
     * (target_type = "all"), is saved as a draft by {@see BroadcastServiceInterface::compose()},
     * and is then immediately queued for delivery via
     * {@see BroadcastServiceInterface::sendNow()}.
     *
     * After dispatch the form is reset and a flash message is set so the
     * super admin gets immediate feedback.
     */
    public function quickBroadcast(BroadcastServiceInterface $broadcastService): void
    {
        $data = $this->validate();

        $content = trim($data['broadcastContent']);

        $broadcast = $broadcastService->compose([
            'title' => $this->buildBroadcastTitle($content),
            'content' => $content,
            'target_type' => BroadcastService::TARGET_ALL,
        ]);

        $broadcastService->sendNow($broadcast);

        $this->broadcastContent = '';
        $this->broadcastTitle = '';

        session()->flash('dashboard-status', 'Broadcast berhasil dikirim ke seluruh tenant.');
    }

    public function render(): View
    {
        return view('livewire.super-admin.dashboard', [
            'growth' => $this->growthData($this->period),
            'systemHealth' => $this->systemHealth(),
            'recentTenants' => $this->recentTenants(),
            'activity' => $this->activityFeed(),
        ]);
    }

    // -----------------------------------------------------------------
    // Per-metric computation
    // -----------------------------------------------------------------

    /**
     * Total Desa Aktif — count of tenants with `is_active = true`. Trend
     * compares the count of tenants whose `created_at` falls within the
     * current calendar month against the previous month.
     */
    private function statDesaAktif(): array
    {
        $current = Tenant::query()->where('is_active', true)->count();
        $trend = $this->trendForCount(Tenant::query());

        return [
            'label' => 'Total Desa Aktif',
            'value' => $this->formatCount($current),
            'icon' => 'location_city',
            'icon_color' => 'emerald',
            'trend' => $trend['label'],
            'trend_direction' => $trend['direction'],
        ];
    }

    /**
     * Total Pengguna — every non-super-admin account across all tenants.
     */
    private function statPengguna(): array
    {
        $base = User::query()->where('role', '!=', AuthService::ROLE_SUPER_ADMIN);

        $current = (clone $base)->count();
        $trend = $this->trendForCount($base);

        return [
            'label' => 'Total Pengguna',
            'value' => $this->formatCount($current),
            'icon' => 'group',
            'icon_color' => 'blue',
            'trend' => $trend['label'],
            'trend_direction' => $trend['direction'],
        ];
    }

    /**
     * Laporan Warga — every citizen report regardless of status.
     */
    private function statLaporan(): array
    {
        $base = Report::withoutTenantScope();

        $current = (clone $base)->count();
        $trend = $this->trendForCount($base);

        // Invert direction so an increase in reports shows as a "down"
        // (rose) trend — more reports is bad news for the platform.
        $direction = match ($trend['direction']) {
            'up' => 'down',
            'down' => 'up',
            default => 'neutral',
        };

        return [
            'label' => 'Laporan Warga',
            'value' => $this->formatCount($current),
            'icon' => 'report',
            'icon_color' => 'rose',
            'trend' => $trend['label'],
            'trend_direction' => $direction,
        ];
    }

    /**
     * Total UMKM — every UMKM record across all tenants.
     */
    private function statUmkm(): array
    {
        $base = Umkm::withoutTenantScope();

        $current = (clone $base)->count();
        $trend = $this->trendForCount($base);

        return [
            'label' => 'Total UMKM',
            'value' => $this->formatCount($current),
            'icon' => 'storefront',
            'icon_color' => 'amber',
            'trend' => $trend['label'],
            'trend_direction' => $trend['direction'],
        ];
    }

    /**
     * Pengunjung/Bulan — sum of `news.views_count` accumulated this month
     * versus the previous month.
     */
    private function statPengunjung(): array
    {
        $now = CarbonImmutable::now();
        $thisMonthStart = $now->startOfMonth();
        $previousMonthStart = $thisMonthStart->subMonth();

        $thisMonth = $this->sumNewsViewsBetween($thisMonthStart, $now);
        $lastMonth = $this->sumNewsViewsBetween($previousMonthStart, $thisMonthStart);

        $trend = $this->buildTrend($thisMonth, $lastMonth);

        return [
            'label' => 'Pengunjung/Bulan',
            'value' => $this->formatCount($thisMonth),
            'icon' => 'visibility',
            'icon_color' => 'indigo',
            'trend' => $trend['label'],
            'trend_direction' => $trend['direction'],
        ];
    }

    /**
     * Penggunaan Storage — platform-wide bytes used vs allocated.
     */
    private function statStorage(): array
    {
        /** @var StorageMonitorInterface $monitor */
        $monitor = app(StorageMonitorInterface::class);

        $platform = $monitor->platformUsage();
        $used = (int) ($platform['total_used'] ?? 0);
        $allocated = (int) ($platform['total_allocated'] ?? 0);

        $percentage = $allocated > 0
            ? round(($used / $allocated) * 100, 1)
            : 0.0;

        $isCritical = $allocated > 0
            && ($used / $allocated) >= self::STORAGE_WARN_THRESHOLD;

        return [
            'label' => 'Penggunaan Storage',
            'value' => $this->formatBytes($used),
            'icon' => 'storage',
            'icon_color' => 'rose',
            'trend' => sprintf('%s%% Kapasitas', $this->formatPercentage($percentage)),
            'trend_direction' => $isCritical ? 'down' : 'neutral',
            'percentage' => (float) $percentage,
            'is_critical' => $isCritical,
        ];
    }

    // -----------------------------------------------------------------
    // Panels & feeds (Requirements 13.3 – 13.7)
    // -----------------------------------------------------------------

    /**
     * Build the data for the "Pertumbuhan & Traffic" chart panel
     * (Requirement 13.3).
     *
     * Returns two equal-length series indexed by an array of x-axis
     * labels:
     *
     *   - growth:  number of tenants newly registered in the bucket
     *   - traffic: news views accumulated in the bucket
     *
     * The bucket size depends on the requested `$period`:
     *   - "minggu": 7 daily buckets ending today (labels: "Sen", "Sel", …)
     *   - "bulan":  4 weekly buckets ending this week (labels: "M-3"…"M-0")
     *   - "tahun":  12 monthly buckets ending this month (labels: "Jan"…"Des")
     *
     * Unknown periods fall back to monthly buckets so the view never
     * renders an empty chart.
     *
     * @return array{
     *     period: string,
     *     labels: array<int, string>,
     *     growth: array<int, int>,
     *     traffic: array<int, int>,
     * }
     */
    public function growthData(?string $period = null): array
    {
        $period = $period ?? $this->period;
        if (! in_array($period, self::PERIODS, true)) {
            $period = self::PERIOD_BULAN;
        }

        return match ($period) {
            self::PERIOD_MINGGU => $this->growthDataDaily(),
            self::PERIOD_TAHUN => $this->growthDataMonthly(),
            default => $this->growthDataWeekly(),
        };
    }

    /**
     * Snapshot of CPU, memory, and I/O utilisation for the
     * "Kesehatan Sistem" panel (Requirement 13.4).
     *
     * Each metric returns:
     *   - percent:   0..100 utilisation
     *   - status:    normal | warning | critical (per the thresholds above)
     *   - display:   short human label (e.g. "42%", "1.2 GB/s")
     *   - icon:      Material Symbols icon name
     *
     * The CPU figure is taken from `sys_getloadavg()` divided by the
     * number of CPU cores (when available); on systems where that is
     * unavailable a deterministic stable mock is returned so the UI
     * still has something sensible to render.
     *
     * The memory figure uses `memory_get_usage()` against
     * `memory_limit` and falls back to a mocked utilisation when the
     * limit is unset (CLI workers commonly run with `-1`).
     *
     * The I/O figure is the bytes-free fraction of the storage disk via
     * `disk_free_space()` / `disk_total_space()`. We call the metric
     * "I/O" loosely — the design only requires a utilisation bar plus
     * a status badge, and disk pressure is the most useful signal we
     * can compute without external tooling.
     *
     * @return array{
     *     overall: array{status: string, label: string},
     *     cpu:    array{percent: float, status: string, display: string, icon: string, label: string, color: string},
     *     memory: array{percent: float, status: string, display: string, icon: string, label: string, color: string},
     *     io:     array{percent: float, status: string, display: string, icon: string, label: string, color: string},
     * }
     */
    public function systemHealth(): array
    {
        $cpu = $this->measureCpu();
        $memory = $this->measureMemory();
        $io = $this->measureIo();

        $statuses = [$cpu['status'], $memory['status'], $io['status']];

        $overallStatus = match (true) {
            in_array('critical', $statuses, true) => 'critical',
            in_array('warning', $statuses, true) => 'warning',
            default => 'normal',
        };

        $overallLabel = match ($overallStatus) {
            'critical' => 'CRITICAL',
            'warning' => 'WARNING',
            default => 'NORMAL',
        };

        return [
            'overall' => [
                'status' => $overallStatus,
                'label' => $overallLabel,
            ],
            'cpu' => $cpu,
            'memory' => $memory,
            'io' => $io,
        ];
    }

    /**
     * Recent tenants for the "Tenant Terbaru" table (Requirement 13.6).
     *
     * Returns the {@see self::RECENT_TENANTS_LIMIT} most recently created
     * tenants ordered by `created_at` descending so the latest sign-ups
     * surface at the top.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Tenant>
     */
    public function recentTenants()
    {
        return Tenant::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_TENANTS_LIMIT)
            ->get();
    }

    /**
     * Activity feed for the "Umpan Aktivitas" panel (Requirement 13.7).
     *
     * Returns the {@see self::ACTIVITY_FEED_LIMIT} most recent SystemLog
     * entries ordered by `created_at` descending. Each entry exposes
     * `level`, `action`, `message`, and `created_at` so the view can
     * render relative timestamps via Carbon::diffForHumans().
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, SystemLog>
     */
    public function activityFeed()
    {
        return SystemLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::ACTIVITY_FEED_LIMIT)
            ->get();
    }

    // -----------------------------------------------------------------
    // Growth-chart bucket helpers
    // -----------------------------------------------------------------

    /**
     * Daily buckets for the "Minggu" toggle. Returns 7 buckets ending
     * today (inclusive), labelled with the localised short day name.
     *
     * @return array{period: string, labels: array<int, string>, growth: array<int, int>, traffic: array<int, int>}
     */
    private function growthDataDaily(): array
    {
        $labels = [];
        $growth = [];
        $traffic = [];

        $today = CarbonImmutable::now()->startOfDay();

        for ($i = 6; $i >= 0; $i--) {
            $start = $today->subDays($i);
            $end = $start->endOfDay();

            $labels[] = ucfirst($start->translatedFormat('D'));
            $growth[] = $this->countTenantsBetween($start, $end);
            $traffic[] = $this->sumNewsViewsBetween($start, $end);
        }

        return [
            'period' => self::PERIOD_MINGGU,
            'labels' => $labels,
            'growth' => $growth,
            'traffic' => $traffic,
        ];
    }

    /**
     * Weekly buckets for the "Bulan" toggle. Returns 4 ISO weeks ending
     * with the current week, labelled "M-3" .. "M-0" so the cadence is
     * obvious at a glance.
     *
     * @return array{period: string, labels: array<int, string>, growth: array<int, int>, traffic: array<int, int>}
     */
    private function growthDataWeekly(): array
    {
        $labels = [];
        $growth = [];
        $traffic = [];

        $thisWeekStart = CarbonImmutable::now()->startOfWeek();

        for ($i = 3; $i >= 0; $i--) {
            $start = $thisWeekStart->subWeeks($i);
            $end = $start->endOfWeek();

            $labels[] = sprintf('M-%d', $i);
            $growth[] = $this->countTenantsBetween($start, $end);
            $traffic[] = $this->sumNewsViewsBetween($start, $end);
        }

        return [
            'period' => self::PERIOD_BULAN,
            'labels' => $labels,
            'growth' => $growth,
            'traffic' => $traffic,
        ];
    }

    /**
     * Monthly buckets for the "Tahun" toggle. Returns 12 calendar months
     * ending with the current month, labelled with the localised short
     * month name.
     *
     * @return array{period: string, labels: array<int, string>, growth: array<int, int>, traffic: array<int, int>}
     */
    private function growthDataMonthly(): array
    {
        $labels = [];
        $growth = [];
        $traffic = [];

        $thisMonthStart = CarbonImmutable::now()->startOfMonth();

        for ($i = 11; $i >= 0; $i--) {
            $start = $thisMonthStart->subMonths($i);
            $end = $start->endOfMonth();

            $labels[] = ucfirst($start->translatedFormat('M'));
            $growth[] = $this->countTenantsBetween($start, $end);
            $traffic[] = $this->sumNewsViewsBetween($start, $end);
        }

        return [
            'period' => self::PERIOD_TAHUN,
            'labels' => $labels,
            'growth' => $growth,
            'traffic' => $traffic,
        ];
    }

    /**
     * Count tenants whose `created_at` falls inside the inclusive window.
     */
    private function countTenantsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) Tenant::query()
            ->whereBetween('created_at', [$from, $to])
            ->count();
    }

    // -----------------------------------------------------------------
    // System-health probes
    // -----------------------------------------------------------------

    /**
     * Measure CPU utilisation. Uses the 1-minute load average divided by
     * the number of available cores, which gives a sensible 0..100
     * percentage on Linux/macOS. Falls back to a deterministic mock when
     * the function is unavailable (Windows, certain hardened php.ini).
     *
     * @return array{percent: float, status: string, display: string, icon: string, label: string, color: string}
     */
    private function measureCpu(): array
    {
        $percent = null;

        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            if (is_array($load) && isset($load[0])) {
                $cores = max(1, $this->detectCpuCores());
                $percent = max(0.0, min(100.0, ((float) $load[0] / $cores) * 100));
            }
        }

        if ($percent === null) {
            // Stable, low-noise mock — the Super Admin still sees a
            // meaningful bar even when the host hides the load average.
            $percent = 35.0;
        }

        $status = $this->statusForPercent($percent);

        return [
            'percent' => round($percent, 1),
            'status' => $status,
            'display' => $this->formatPercentage($percent).'%',
            'icon' => 'memory',
            'label' => 'CPU Core',
            'color' => $this->colorForStatus($status),
        ];
    }

    /**
     * Measure memory utilisation. Compares `memory_get_usage(true)`
     * against `memory_limit` from php.ini. When the limit is unset
     * (`-1`) or unparseable a fixed mock is returned.
     *
     * @return array{percent: float, status: string, display: string, icon: string, label: string, color: string}
     */
    private function measureMemory(): array
    {
        $used = (int) memory_get_usage(true);
        $limit = $this->parseMemoryLimit((string) ini_get('memory_limit'));

        if ($limit > 0) {
            $percent = max(0.0, min(100.0, ($used / $limit) * 100));
        } else {
            $percent = 55.0;
        }

        $status = $this->statusForPercent($percent);

        return [
            'percent' => round($percent, 1),
            'status' => $status,
            'display' => $this->formatPercentage($percent).'%',
            'icon' => 'dns',
            'label' => 'Memory (RAM)',
            'color' => $this->colorForStatus($status),
        ];
    }

    /**
     * Measure storage pressure as a stand-in for "I/O Network". Uses
     * `disk_free_space()` and `disk_total_space()` against the storage
     * path; on filesystems where those are unavailable a fixed mock is
     * returned.
     *
     * @return array{percent: float, status: string, display: string, icon: string, label: string, color: string}
     */
    private function measureIo(): array
    {
        $path = storage_path();
        $percent = null;

        if (function_exists('disk_total_space') && function_exists('disk_free_space')) {
            $total = @disk_total_space($path);
            $free = @disk_free_space($path);

            if (is_numeric($total) && is_numeric($free) && (float) $total > 0) {
                $used = max(0.0, (float) $total - (float) $free);
                $percent = max(0.0, min(100.0, ($used / (float) $total) * 100));
            }
        }

        if ($percent === null) {
            $percent = 30.0;
        }

        $status = $this->statusForPercent($percent);

        return [
            'percent' => round($percent, 1),
            'status' => $status,
            'display' => $this->formatPercentage($percent).'%',
            'icon' => 'cloud',
            'label' => 'I/O Network',
            'color' => $this->colorForStatus($status),
        ];
    }

    /**
     * Map a 0..100 utilisation to normal / warning / critical using the
     * thresholds defined at the top of the class.
     */
    private function statusForPercent(float $percent): string
    {
        if ($percent >= self::HEALTH_CRITICAL_PERCENT) {
            return 'critical';
        }

        if ($percent >= self::HEALTH_WARN_PERCENT) {
            return 'warning';
        }

        return 'normal';
    }

    /**
     * Tailwind color class for the per-metric progress bar fill, picked
     * to match the status badge palette.
     */
    private function colorForStatus(string $status): string
    {
        return match ($status) {
            'critical' => 'bg-rose-500',
            'warning' => 'bg-amber-500',
            default => 'bg-emerald-500',
        };
    }

    /**
     * Best-effort detection of the number of CPU cores. Reads
     * `/proc/cpuinfo` on Linux (the most reliable signal in containers)
     * and falls back to 1 when the file is unavailable.
     */
    private function detectCpuCores(): int
    {
        $cpuinfo = '/proc/cpuinfo';
        if (is_readable($cpuinfo)) {
            $contents = @file_get_contents($cpuinfo);
            if (is_string($contents)) {
                $matches = [];
                preg_match_all('/^processor\s*:/m', $contents, $matches);
                $cores = count($matches[0] ?? []);
                if ($cores > 0) {
                    return $cores;
                }
            }
        }

        return 1;
    }

    /**
     * Parse a php.ini-style memory size string (e.g. "128M", "1G", "-1")
     * to a byte count. Returns 0 for unset/unlimited values so callers
     * can short-circuit to a mocked utilisation.
     */
    private function parseMemoryLimit(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) substr($value, 0, -1);

        return match ($unit) {
            'g' => (int) ($number * 1024 * 1024 * 1024),
            'm' => (int) ($number * 1024 * 1024),
            'k' => (int) ($number * 1024),
            default => is_numeric($value) ? (int) $value : 0,
        };
    }

    // -----------------------------------------------------------------
    // Generic helpers
    // -----------------------------------------------------------------

    /**
     * Compare counts of records created this month vs last month for any
     * Eloquent query and return a trend descriptor (label + direction).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @return array{label: string, direction: string}
     */
    private function trendForCount($query): array
    {
        $now = CarbonImmutable::now();
        $thisMonthStart = $now->startOfMonth();
        $previousMonthStart = $thisMonthStart->subMonth();

        $thisMonth = (clone $query)
            ->whereBetween('created_at', [$thisMonthStart, $now])
            ->count();

        $lastMonth = (clone $query)
            ->whereBetween('created_at', [$previousMonthStart, $thisMonthStart])
            ->count();

        return $this->buildTrend($thisMonth, $lastMonth);
    }

    /**
     * Compute the percent change from `$previous` to `$current` and map
     * the sign to the up/down/neutral visual treatment.
     *
     * @return array{label: string, direction: string}
     */
    private function buildTrend(int $current, int $previous): array
    {
        if ($previous === 0 && $current === 0) {
            return ['label' => '0%', 'direction' => 'neutral'];
        }

        if ($previous === 0) {
            return ['label' => '+100%', 'direction' => 'up'];
        }

        $delta = (($current - $previous) / $previous) * 100;
        $rounded = round($delta, 1);

        if ($rounded === 0.0) {
            return ['label' => '0%', 'direction' => 'neutral'];
        }

        $sign = $rounded > 0 ? '+' : '';

        return [
            'label' => sprintf('%s%s%%', $sign, $this->formatPercentage($rounded)),
            'direction' => $rounded > 0 ? 'up' : 'down',
        ];
    }

    /**
     * Sum `news.views_count` for articles created in the given window.
     */
    private function sumNewsViewsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) DB::table('news')
            ->whereBetween('created_at', [$from, $to])
            ->sum('views_count');
    }

    /**
     * Build a sensible broadcast title from the message body. Takes the
     * first ~60 characters and trims to the nearest word boundary so
     * the title reads as a clean preview rather than a chopped sentence.
     */
    private function buildBroadcastTitle(string $content): string
    {
        $stripped = trim(preg_replace('/\s+/', ' ', $content) ?? '');
        if ($stripped === '') {
            return 'Siaran Cepat';
        }

        if (mb_strlen($stripped) <= 60) {
            return $stripped;
        }

        $truncated = mb_substr($stripped, 0, 60);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false && $lastSpace > 20) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return $truncated.'…';
    }

    /**
     * Format an integer count compactly (1.2k, 3.4M).
     */
    private function formatCount(int $value): string
    {
        if ($value >= 1_000_000) {
            return $this->trimZero($value / 1_000_000) . 'M';
        }

        if ($value >= 1_000) {
            return $this->trimZero($value / 1_000) . 'k';
        }

        return number_format($value);
    }

    /**
     * Format a byte count into a human readable size (KB, MB, GB, TB).
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        if ($power === 0) {
            return $bytes . ' B';
        }

        return $this->trimZero(round($value, 1)) . ' ' . $units[$power];
    }

    /**
     * Trim trailing `.0` from a stringified float.
     */
    private function trimZero(float $value): string
    {
        $formatted = (string) round($value, 1);

        return str_ends_with($formatted, '.0')
            ? substr($formatted, 0, -2)
            : $formatted;
    }

    /**
     * Format a percentage value without unnecessary trailing zeros.
     */
    private function formatPercentage(float $value): string
    {
        return $this->trimZero($value);
    }
}
