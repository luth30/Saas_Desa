<div>
    {{-- Welcome header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Overview Sistem
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Metrik kunci ekosistem DesaEtam.
            </p>
        </div>
        <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-xl border border-slate-200 text-slate-600 shadow-sm font-medium text-sm">
            <span class="material-symbols-outlined text-[18px] text-emerald-600">calendar_month</span>
            <span>{{ now()->translatedFormat('j F Y') }}</span>
        </div>
    </div>

    {{-- Flash status from the "Siaran Cepat" panel (Requirement 13.5). --}}
    @if (session()->has('dashboard-status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 font-medium flex items-center gap-2 animate-fade-slide-up"
             data-testid="dashboard-flash">
            <span class="material-symbols-outlined text-[18px] text-emerald-600">check_circle</span>
            {{ session('dashboard-status') }}
        </div>
    @endif

    {{--
        Statistics grid (Requirements 13.1, 13.2, 13.8).

        `wire:poll.30s="loadStats"` refreshes the figures every 30 seconds
        without a full page reload — the surrounding header and chrome are
        not re-fetched, only this section.
    --}}
    <section
        wire:poll.30s="loadStats"
        class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4"
        data-testid="super-admin-stats-grid"
    >
        @foreach (['desa_aktif', 'pengguna', 'laporan', 'umkm', 'pengunjung'] as $index => $key)
            @php
                $card = $stats[$key];
                $statIconStyles = [
                    'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50',
                    'blue'    => 'bg-blue-50 text-blue-600 ring-1 ring-blue-100/50',
                    'rose'    => 'bg-rose-50 text-rose-600 ring-1 ring-rose-100/50',
                    'amber'   => 'bg-amber-50 text-amber-600 ring-1 ring-amber-100/50',
                    'indigo'  => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100/50',
                    'slate'   => 'bg-slate-50 text-slate-600 ring-1 ring-slate-100/50',
                ][$card['icon_color']] ?? 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50';

                $statTrendStyles = match ($card['trend_direction']) {
                    'down'    => 'bg-rose-100 text-rose-700',
                    'neutral' => 'bg-slate-100 text-slate-500',
                    default   => 'bg-emerald-100 text-emerald-700',
                };

                $statTrendIcon = match ($card['trend_direction']) {
                    'down'    => 'trending_down',
                    'neutral' => 'remove',
                    default   => 'trending_up',
                };

                $statDelay = 'delay-' . (($index + 1) * 100);
            @endphp
            <div class="premium-card p-5 relative overflow-hidden group animate-fade-slide-up {{ $statDelay }}"
                 data-testid="stat-card-{{ str_replace('_', '-', $key) }}">
                <div class="relative z-10">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-2.5 rounded-xl {{ $statIconStyles }}">
                            <span class="material-symbols-outlined">{{ $card['icon'] }}</span>
                        </div>
                        <span class="text-[11px] font-bold flex items-center gap-0.5 px-2 py-1 rounded-md {{ $statTrendStyles }}">
                            <span class="material-symbols-outlined text-[12px]">{{ $statTrendIcon }}</span>
                            {{ $card['trend'] }}
                        </span>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800 mb-1" style="font-family: var(--font-display);">
                        {{ $card['value'] }}
                    </h3>
                    <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                </div>
            </div>
        @endforeach

        {{-- Storage card (Requirement 13.2): special treatment when >80%. --}}
        @php
            $storage = $stats['storage'];
        @endphp
        <div
            class="premium-card p-5 relative overflow-hidden animate-fade-slide-up delay-600 {{ $storage['is_critical'] ? 'border-rose-200' : '' }}"
            data-testid="stat-card-storage"
        >
            @if ($storage['is_critical'])
                <div class="absolute inset-0 bg-gradient-to-br from-rose-50/50 to-transparent pointer-events-none"></div>

                <div class="absolute bottom-0 left-0 w-full h-1 bg-slate-100" data-testid="storage-progress-track">
                    <div
                        class="h-full bg-rose-500 transition-all"
                        style="width: {{ min(100, max(0, $storage['percentage'])) }}%;"
                        data-testid="storage-progress-fill"
                    ></div>
                </div>
            @endif

            <div class="relative z-10">
                <div class="flex justify-between items-start mb-4">
                    <div class="p-2.5 rounded-xl {{ $storage['is_critical'] ? 'bg-rose-100 text-rose-600' : 'bg-rose-50 text-rose-600 ring-1 ring-rose-100/50' }}">
                        <span class="material-symbols-outlined">{{ $storage['icon'] }}</span>
                    </div>

                    <span
                        class="text-[11px] font-bold px-2 py-1 rounded-md {{ $storage['is_critical'] ? 'bg-rose-100 text-rose-700 animate-pulse' : 'bg-slate-100 text-slate-500' }}"
                        data-testid="storage-badge"
                    >
                        {{ $storage['trend'] }}
                    </span>
                </div>

                <h3 class="text-2xl font-bold mb-1 {{ $storage['is_critical'] ? 'text-rose-600' : 'text-slate-800' }}"
                    style="font-family: var(--font-display);">
                    {{ $storage['value'] }}
                </h3>

                <p class="text-xs font-medium text-slate-500">{{ $storage['label'] }}</p>
            </div>
        </div>
    </section>

    {{--
        Main grid: chart + tenants table on the left (lg:col-span-2),
        system health + broadcast + activity feed on the right column.
    --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ============================================================
             Left column (span 2): chart panel + recent tenants table
             ============================================================ --}}
        <div class="lg:col-span-2 space-y-6">

            {{--
                "Pertumbuhan & Traffic" line chart (Requirement 13.3).

                Renders two series — Pertumbuhan Desa (emerald) and Traffic
                Pengunjung (blue) — over a period togglable between Minggu
                / Bulan / Tahun. The actual chart is drawn by Chart.js
                (loaded from a CDN at the bottom of the layout). The
                Alpine wrapper bootstraps the chart on first paint and
                keeps it in sync with the Livewire `growth` payload by
                listening to Livewire's morph cycle.
            --}}
            <section
                class="glass-panel rounded-3xl p-6 sm:p-8 animate-fade-slide-up delay-300 relative overflow-hidden"
                style="box-shadow: var(--shadow-glass);"
                data-testid="growth-chart-panel"
                x-data="{ chart: null }"
                x-init="$nextTick(() => { window.__dashboardGrowthInit($refs.canvas, $el) })"
            >
                <div class="absolute -top-40 -right-40 w-96 h-96 rounded-full blur-3xl pointer-events-none"
                     style="background: rgba(52, 211, 153, 0.1);"></div>

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4 relative z-10">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800"
                            style="font-family: var(--font-display);">
                            Pertumbuhan &amp; Traffic
                        </h3>
                        <p class="text-xs font-medium text-slate-500 mt-1">
                            Metrik performa platform keseluruhan
                        </p>
                    </div>

                    {{-- Period toggle (Requirement 13.3) --}}
                    <div class="flex bg-slate-100/80 p-1 rounded-lg backdrop-blur-sm border border-slate-200/50"
                         role="tablist"
                         aria-label="Periode grafik"
                         data-testid="growth-period-toggle">
                        @foreach ([
                            \App\Livewire\SuperAdmin\Dashboard::PERIOD_MINGGU => 'Minggu',
                            \App\Livewire\SuperAdmin\Dashboard::PERIOD_BULAN  => 'Bulan',
                            \App\Livewire\SuperAdmin\Dashboard::PERIOD_TAHUN  => 'Tahun',
                        ] as $key => $label)
                            <button
                                type="button"
                                role="tab"
                                aria-selected="{{ $period === $key ? 'true' : 'false' }}"
                                wire:click="setPeriod('{{ $key }}')"
                                data-testid="growth-period-{{ $key }}"
                                class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all
                                    {{ $period === $key
                                        ? 'bg-white text-emerald-600 shadow-sm border border-slate-200/50'
                                        : 'text-slate-500 hover:text-slate-700' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Hidden payload for chart data --}}
                <div x-ref="payload" class="hidden">{!! json_encode($growth, JSON_THROW_ON_ERROR) !!}</div>

                <div class="h-72 w-full relative z-10">
                    <canvas x-ref="canvas" wire:ignore></canvas>
                </div>

                <div class="flex justify-center gap-8 mt-6 relative z-10 border-t border-slate-100 pt-4">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm"></div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Pertumbuhan Desa
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-blue-500 shadow-sm"></div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Traffic Pengunjung
                        </span>
                    </div>
                </div>
            </section>

            {{--
                "Tenant Terbaru" table (Requirement 13.6).
            --}}
            <section class="premium-card overflow-hidden p-0 animate-fade-slide-up delay-400" data-testid="recent-tenants-panel">
                <header class="p-6 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white/50">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">Tenant Terbaru</h3>
                        <p class="text-xs font-medium text-slate-500 mt-1">Registrasi desa aktif terakhir</p>
                    </div>
                    <a href="{{ route('super-admin.tenants.index') }}" wire:navigate data-testid="recent-tenants-see-all" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition-colors">Lihat Semua</a>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 text-[10px] uppercase tracking-wider font-bold text-slate-500 [&>th]:py-4 [&>th]:px-6 [&>th]:font-semibold">
                                <th>Nama Desa</th>
                                <th>Domain</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-100 [&>tr]:hover:bg-slate-50/80 [&>tr]:transition-colors [&>tr>td]:py-4 [&>tr>td]:px-6">
                            @if ($recentTenants->isEmpty())
                                <tr>
                                    <td colspan="4" class="text-center text-sm text-slate-500 py-10">Belum ada tenant yang terdaftar.</td>
                                </tr>
                            @else
                                @foreach ($recentTenants as $tenant)
                                    <tr data-testid="recent-tenant-row" class="group">
                                        <td>
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-700 font-bold text-sm ring-1 ring-emerald-200/50">
                                                    {{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-slate-800 group-hover:text-emerald-600 transition-colors">{{ $tenant->name }}</p>
                                                    <p class="text-xs text-slate-500">{{ $tenant->kabupaten ?? '—' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-slate-600 font-medium">{{ $tenant->domain }}</td>
                                        <td>
                                            @if ($tenant->is_active)
                                                <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm bg-emerald-50 text-emerald-700 border-emerald-200/50">
                                                    <span class="w-1.5 h-1.5 rounded-full animate-pulse" style="background-color: #10b981;"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm bg-slate-50 text-slate-600 border-slate-200/50">
                                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: #94a3b8;"></span>
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a href="{{ route('super-admin.tenants.show', $tenant) }}" wire:navigate class="inline-flex items-center justify-center text-slate-400 hover:text-emerald-600 transition-colors p-1.5 rounded-lg hover:bg-emerald-50" aria-label="Detail tenant">
                                                <span class="material-symbols-outlined text-[20px]">more_vert</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- ============================================================
             Right column: system health, broadcast composer, activity feed
             ============================================================ --}}
        <div class="space-y-6">

            {{--
                "Kesehatan Sistem" panel (Requirement 13.4).

                Renders three utilisation bars (CPU, Memory, I/O) with a
                global NORMAL / WARNING / CRITICAL badge.
            --}}
            @php
                $health = $systemHealth;
                $overallPalette = match ($health['overall']['status']) {
                    'critical' => ['bg' => 'bg-rose-50', 'border' => 'border-rose-100', 'text' => 'text-rose-700', 'dot' => 'bg-rose-500'],
                    'warning' => ['bg' => 'bg-amber-50', 'border' => 'border-amber-100', 'text' => 'text-amber-700', 'dot' => 'bg-amber-500'],
                    default => ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-100', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500'],
                };
            @endphp
            <section class="premium-card p-6 animate-fade-slide-up delay-400"
                     data-testid="system-health-panel">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-base font-bold text-slate-800"
                        style="font-family: var(--font-display);">
                        Kesehatan Sistem
                    </h3>
                    <div class="flex items-center gap-1.5 px-2.5 py-1 {{ $overallPalette['bg'] }} border {{ $overallPalette['border'] }} rounded-md"
                         data-testid="system-health-overall-badge"
                         data-status="{{ $health['overall']['status'] }}">
                        <div class="w-1.5 h-1.5 rounded-full {{ $overallPalette['dot'] }} animate-pulse"></div>
                        <span class="text-[10px] {{ $overallPalette['text'] }} font-bold uppercase tracking-wide">
                            {{ $health['overall']['label'] }}
                        </span>
                    </div>
                </div>

                <div class="space-y-5">
                    @foreach (['cpu', 'memory', 'io'] as $key)
                        @php
                            $metric = $health[$key];
                        @endphp
                        <div data-testid="system-health-{{ $key }}"
                             data-status="{{ $metric['status'] }}">
                            <div class="flex justify-between items-end mb-1.5">
                                <span class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">{{ $metric['icon'] }}</span>
                                    {{ $metric['label'] }}
                                </span>
                                <span class="text-sm font-bold text-slate-800">{{ $metric['display'] }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="{{ $metric['color'] }} h-full rounded-full transition-all"
                                     style="width: {{ min(100, max(2, $metric['percent'])) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{--
                "Siaran Cepat" panel (Requirement 13.5).

                Composes a draft broadcast targeting all tenants and
                immediately queues it for delivery.
            --}}
            <section class="premium-card p-6 animate-fade-slide-up delay-500 relative overflow-hidden group"
                     data-testid="quick-broadcast-panel">
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent pointer-events-none"></div>

                <h3 class="text-base font-bold text-slate-800 mb-2 flex items-center gap-2"
                    style="font-family: var(--font-display);">
                    <span class="material-symbols-outlined text-emerald-600 text-[20px]">campaign</span>
                    Siaran Cepat
                </h3>
                <p class="text-xs font-medium text-slate-500 mb-4">
                    Push notifikasi ke semua dashboard tenant.
                </p>

                <form wire:submit="quickBroadcast" class="relative" data-testid="quick-broadcast-form">
                    <div class="relative mb-4">
                        <textarea
                            wire:model="broadcastContent"
                            rows="3"
                            placeholder="Ketik pengumuman..."
                            data-testid="quick-broadcast-textarea"
                            class="w-full rounded-xl border-slate-200 bg-slate-50/50 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-sm p-3.5 shadow-sm placeholder:text-slate-400 resize-none transition-all"
                        ></textarea>
                        @error('broadcastContent')
                            <p class="text-xs text-rose-600 mt-2 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="quickBroadcast"
                        data-testid="quick-broadcast-submit"
                        class="w-full bg-slate-900 text-white px-4 py-2.5 rounded-xl hover:bg-slate-800 transition-all font-semibold text-sm flex items-center justify-center gap-2 group-hover:shadow-lg disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <span class="material-symbols-outlined text-[18px]" wire:loading.remove wire:target="quickBroadcast">send</span>
                        <span class="material-symbols-outlined text-[18px] animate-spin" wire:loading wire:target="quickBroadcast">progress_activity</span>
                        <span wire:loading.remove wire:target="quickBroadcast">Kirim Broadcast</span>
                        <span wire:loading wire:target="quickBroadcast">Mengirim…</span>
                    </button>
                </form>
            </section>

            {{--
                "Umpan Aktivitas" feed (Requirement 13.7).

                Surfaces the last 10 SystemLog entries with relative
                timestamps and a colored marker per log level.
            --}}
            <section class="premium-card p-6 animate-fade-slide-up delay-600"
                     data-testid="activity-feed-panel">
                <div class="flex justify-between items-center mb-5">
                    <h3 class="text-base font-bold text-slate-800"
                        style="font-family: var(--font-display);">
                        Umpan Aktivitas
                    </h3>
                </div>

                @if ($activity->isEmpty())
                    <p class="text-sm text-slate-500 py-6 text-center">
                        Belum ada aktivitas tercatat.
                    </p>
                @else
                    <ul class="relative border-l-2 border-slate-100 ml-3 space-y-6 pb-2"
                        data-testid="activity-feed-list">
                        @foreach ($activity as $log)
                            @php
                                $dotColor = match ($log->level) {
                                    'critical', 'error' => 'bg-rose-500',
                                    'warning' => 'bg-amber-500',
                                    'info' => 'bg-blue-500',
                                    default => 'bg-emerald-500',
                                };
                                $title = \Illuminate\Support\Str::headline($log->action ?? 'event');
                            @endphp
                            <li class="relative pl-5" data-testid="activity-feed-item">
                                <div class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-4 border-white {{ $dotColor }} shadow-sm"></div>
                                <p class="text-sm font-bold text-slate-800 leading-tight">{{ $title }}</p>
                                <p class="text-xs font-medium text-slate-500 mt-1">{{ $log->message }}</p>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mt-2 block">
                                    {{ $log->created_at?->diffForHumans() ?? '' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    {{-- Chart initialization script --}}
    <script wire:ignore>
        window.__dashboardGrowthInit = function(canvas, el) {
            if (typeof Chart === 'undefined') {
                setTimeout(function() { window.__dashboardGrowthInit(canvas, el); }, 100);
                return;
            }
            var payloadEl = el.querySelector('[x-ref="payload"]');
            if (!payloadEl) return;
            var payload = JSON.parse(payloadEl.textContent);
            var ctx = canvas.getContext('2d');
            var chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: payload.labels,
                    datasets: [
                        {
                            label: 'Pertumbuhan Desa',
                            data: payload.growth,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16,185,129,0.15)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#10b981',
                            pointBorderWidth: 2
                        },
                        {
                            label: 'Traffic Pengunjung',
                            data: payload.traffic,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59,130,246,0.15)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#3b82f6',
                            pointBorderWidth: 2
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: 'rgba(15,23,42,0.95)', padding: 12, cornerRadius: 12 }
                    },
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11, weight: '500' } } },
                        y: { beginAtZero: true, grid: { color: 'rgba(226,232,240,0.6)', drawBorder: false }, ticks: { color: '#94a3b8', font: { size: 11 } } }
                    }
                }
            });
        };
    </script>
</div>
