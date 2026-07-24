<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Analytics Platform
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Metrik dan tren platform secara keseluruhan. Data di-cache selama 15 menit.
            </p>
        </div>
    </div>

    {{-- Period selector --}}
    <div class="flex items-center gap-2 animate-fade-slide-up delay-100">
        @php
            $periodLabels = ['7d' => '7 Hari', '30d' => '30 Hari', '90d' => '90 Hari', '1y' => '1 Tahun'];
        @endphp
        @foreach ($periodLabels as $value => $label)
            <button type="button"
                    wire:click="setPeriod('{{ $value }}')"
                    class="px-4 py-2 rounded-xl text-sm font-semibold transition-all {{ $period === $value ? 'bg-emerald-600 text-white shadow-md' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Summary metrics --}}
    <section class="grid grid-cols-2 md:grid-cols-4 gap-4 animate-fade-slide-up delay-200">
        @php
            $metricCards = [
                ['label' => 'Total Tenant Aktif', 'value' => number_format($metrics['total_tenants']), 'icon' => 'location_city', 'color' => 'emerald'],
                ['label' => 'Total Pengguna', 'value' => number_format($metrics['total_users']), 'icon' => 'group', 'color' => 'blue'],
                ['label' => 'Total Laporan', 'value' => number_format($metrics['total_reports']), 'icon' => 'flag', 'color' => 'amber'],
                ['label' => 'Total UMKM', 'value' => number_format($metrics['total_umkms']), 'icon' => 'storefront', 'color' => 'indigo'],
            ];
        @endphp
        @foreach ($metricCards as $idx => $card)
            @php
                $iconStyles = match ($card['color']) {
                    'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50',
                    'blue' => 'bg-blue-50 text-blue-600 ring-1 ring-blue-100/50',
                    'amber' => 'bg-amber-50 text-amber-600 ring-1 ring-amber-100/50',
                    'indigo' => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100/50',
                    default => 'bg-slate-50 text-slate-600 ring-1 ring-slate-100/50',
                };
            @endphp
            <div class="premium-card p-5 animate-fade-slide-up delay-{{ ($idx + 1) * 100 }}">
                <div class="flex justify-between items-start mb-3">
                    <div class="p-2.5 rounded-xl {{ $iconStyles }}">
                        <span class="material-symbols-outlined">{{ $card['icon'] }}</span>
                    </div>
                </div>
                <h3 class="text-2xl font-bold text-slate-800 mb-1" style="font-family: var(--font-display);">
                    {{ $card['value'] }}
                </h3>
                <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Chart.js line charts — growth trends --}}
    <div class="premium-card p-6 animate-fade-slide-up delay-300"
         x-data='{
            chart: null,
            payload: {!! json_encode($chartData) !!},
            init() { this.render(); },
            render() {
                if (typeof Chart === "undefined") {
                    setTimeout(() => this.render(), 100);
                    return;
                }
                const ctx = this.$refs.growthCanvas.getContext("2d");
                if (this.chart) {
                    this.chart.data.labels = this.payload.labels;
                    this.chart.data.datasets[0].data = this.payload.tenants;
                    this.chart.data.datasets[1].data = this.payload.users;
                    this.chart.data.datasets[2].data = this.payload.reports;
                    this.chart.data.datasets[3].data = this.payload.umkms;
                    this.chart.update();
                    return;
                }
                this.chart = new Chart(ctx, {
                    type: "line",
                    data: {
                        labels: this.payload.labels,
                        datasets: [
                            {
                                label: "Tenant",
                                data: this.payload.tenants,
                                borderColor: "#10b981",
                                backgroundColor: "rgba(16, 185, 129, 0.1)",
                                borderWidth: 2.5,
                                tension: 0.4,
                                fill: true,
                                pointRadius: 3,
                                pointBackgroundColor: "#fff",
                                pointBorderColor: "#10b981",
                                pointBorderWidth: 2,
                            },
                            {
                                label: "Pengguna",
                                data: this.payload.users,
                                borderColor: "#3b82f6",
                                backgroundColor: "rgba(59, 130, 246, 0.1)",
                                borderWidth: 2.5,
                                tension: 0.4,
                                fill: true,
                                pointRadius: 3,
                                pointBackgroundColor: "#fff",
                                pointBorderColor: "#3b82f6",
                                pointBorderWidth: 2,
                            },
                            {
                                label: "Laporan",
                                data: this.payload.reports,
                                borderColor: "#f59e0b",
                                backgroundColor: "rgba(245, 158, 11, 0.1)",
                                borderWidth: 2.5,
                                tension: 0.4,
                                fill: true,
                                pointRadius: 3,
                                pointBackgroundColor: "#fff",
                                pointBorderColor: "#f59e0b",
                                pointBorderWidth: 2,
                            },
                            {
                                label: "UMKM",
                                data: this.payload.umkms,
                                borderColor: "#6366f1",
                                backgroundColor: "rgba(99, 102, 241, 0.1)",
                                borderWidth: 2.5,
                                tension: 0.4,
                                fill: true,
                                pointRadius: 3,
                                pointBackgroundColor: "#fff",
                                pointBorderColor: "#6366f1",
                                pointBorderWidth: 2,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: "index" },
                        plugins: {
                            legend: {
                                position: "top",
                                labels: { usePointStyle: true, padding: 20, font: { size: 12, weight: "500" } },
                            },
                            tooltip: {
                                backgroundColor: "rgba(15,23,42,0.95)",
                                padding: 12,
                                cornerRadius: 12,
                            },
                        },
                        scales: {
                            y: { beginAtZero: true, grid: { color: "rgba(0,0,0,0.04)", drawBorder: false }, ticks: { color: "#94a3b8", font: { size: 11 } } },
                            x: { grid: { display: false }, ticks: { color: "#64748b", font: { size: 11, weight: "500" } } },
                        },
                    },
                });
            }
         }'
         x-effect="payload = {!! json_encode($chartData) !!}; render();"
    >
        <header class="mb-5">
            <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                Tren Pertumbuhan Platform
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                Pertumbuhan kumulatif tenant, pengguna, laporan, dan UMKM dalam periode yang dipilih.
            </p>
        </header>
        <div class="h-80">
            <canvas x-ref="growthCanvas"></canvas>
        </div>
    </div>

    {{-- Two columns: Top tenants + Geographic distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Top 10 tenants by activity --}}
        <div class="premium-card p-6 animate-fade-slide-up delay-400">
            <header class="mb-4">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Top 10 Tenant berdasarkan Aktivitas
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Skor aktivitas = jumlah pengguna + laporan + UMKM.
                </p>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100">
                            <th class="text-left py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">#</th>
                            <th class="text-left py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Tenant</th>
                            <th class="text-right py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Users</th>
                            <th class="text-right py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Laporan</th>
                            <th class="text-right py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">UMKM</th>
                            <th class="text-right py-2 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($topTenants) > 0)
                            @foreach ($topTenants as $idx => $tenant)
                                <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors" wire:key="top-tenant-{{ $tenant['id'] }}">
                                    <td class="py-2.5 px-2 text-slate-500 font-medium">{{ $idx + 1 }}</td>
                                    <td class="py-2.5 px-2">
                                        <div class="font-semibold text-slate-800">{{ $tenant['name'] }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $tenant['kabupaten'] ?? '-' }}, {{ $tenant['provinsi'] ?? '-' }}</div>
                                    </td>
                                    <td class="py-2.5 px-2 text-right text-slate-700">{{ number_format($tenant['users']) }}</td>
                                    <td class="py-2.5 px-2 text-right text-slate-700">{{ number_format($tenant['reports']) }}</td>
                                    <td class="py-2.5 px-2 text-right text-slate-700">{{ number_format($tenant['umkms']) }}</td>
                                    <td class="py-2.5 px-2 text-right font-bold text-emerald-700">{{ number_format($tenant['activity_score']) }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="6" class="text-center py-12 text-sm text-slate-500">
                                    Belum ada data aktivitas tenant.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Geographic distribution bar chart --}}
        <div class="premium-card p-6 animate-fade-slide-up delay-500"
             x-data='{
                geoChart: null,
                geoData: {!! json_encode($geoDistribution) !!},
                init() { this.renderGeo(); },
                renderGeo() {
                    if (typeof Chart === "undefined") {
                        setTimeout(() => this.renderGeo(), 100);
                        return;
                    }
                    const ctx = this.$refs.geoCanvas.getContext("2d");
                    if (this.geoChart) {
                        this.geoChart.data.labels = this.geoData.map(item => item.provinsi);
                        this.geoChart.data.datasets[0].data = this.geoData.map(item => item.count);
                        this.geoChart.update();
                        return;
                    }
                    this.geoChart = new Chart(ctx, {
                        type: "bar",
                        data: {
                            labels: this.geoData.map(item => item.provinsi),
                            datasets: [{
                                label: "Jumlah Tenant",
                                data: this.geoData.map(item => item.count),
                                backgroundColor: "rgba(16, 185, 129, 0.7)",
                                borderColor: "#10b981",
                                borderWidth: 1,
                                borderRadius: 4,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: "y",
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: "rgba(15,23,42,0.95)",
                                    padding: 10,
                                    cornerRadius: 8,
                                },
                            },
                            scales: {
                                x: { beginAtZero: true, grid: { color: "rgba(0,0,0,0.04)", drawBorder: false }, ticks: { color: "#94a3b8", font: { size: 11 } } },
                                y: { grid: { display: false }, ticks: { color: "#64748b", font: { size: 11, weight: "500" } } },
                            },
                        },
                    });
                }
             }'
             x-effect="geoData = {!! json_encode($geoDistribution) !!}; renderGeo();"
        >
            <header class="mb-4">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Distribusi Geografis (Provinsi)
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Jumlah tenant aktif per provinsi.
                </p>
            </header>
            <div class="h-80">
                <canvas x-ref="geoCanvas"></canvas>
            </div>
        </div>
    </div>

    {{-- Chart.js CDN --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    @endpush
</div>
