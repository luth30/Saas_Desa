{{--
    Super Admin → "Monitoring Storage" page (Requirements 20.1, 20.4, 20.6).
    Rewritten to use inline HTML only (no x-components) for PHP 8.5 compatibility.
--}}

@php
    $formatBytes = function (int $bytes): string {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $exp = (int) floor(log($bytes, 1024));
        $exp = min($exp, count($units) - 1);
        $value = $bytes / (1024 ** $exp);
        $decimals = $value >= 100 || $exp === 0 ? 0 : ($value >= 10 ? 1 : 2);
        return number_format($value, $decimals, '.', '').' '.$units[$exp];
    };

    $badgeFor = function (string $status): array {
        return match ($status) {
            'exceeded' => ['label' => 'Quota Exceeded', 'bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200', 'dot' => '#e11d48', 'pulsing' => true],
            'warn'     => ['label' => 'Warning ≥ 80%', 'bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'dot' => '#f59e0b', 'pulsing' => true],
            default    => ['label' => 'Aman', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'dot' => '#10b981', 'pulsing' => false],
        };
    };

    $barClassFor = function (string $status): string {
        return match ($status) {
            'exceeded' => 'bg-rose-500',
            'warn'     => 'bg-amber-500',
            default    => 'bg-emerald-500',
        };
    };
@endphp

<div class="space-y-6" wire:poll.60s>
    {{-- Page heading --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Monitoring Storage
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Penggunaan storage platform — total {{ count($topTenants) }} tenant teratas dirinci di bawah.
            </p>
        </div>
    </div>

    {{-- Platform totals --}}
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="premium-card p-5 animate-fade-slide-up delay-100">
            <div class="flex justify-between items-start mb-3">
                <div class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50">
                    <span class="material-symbols-outlined">cloud</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-slate-800 mb-1" style="font-family: var(--font-display);">
                {{ $formatBytes($totalUsed) }}
            </h3>
            <p class="text-xs font-medium text-slate-500">Total Storage Terpakai</p>
        </div>

        <div class="premium-card p-5 animate-fade-slide-up delay-200">
            <div class="flex justify-between items-start mb-3">
                <div class="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100/50">
                    <span class="material-symbols-outlined">data_usage</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-slate-800 mb-1" style="font-family: var(--font-display);">
                {{ $formatBytes($totalAllocated) }}
            </h3>
            <p class="text-xs font-medium text-slate-500">Total Kuota Dialokasikan</p>
        </div>

        <div class="premium-card p-5 animate-fade-slide-up delay-300">
            <div class="flex justify-between items-start mb-3">
                <div class="p-2.5 rounded-xl {{ $platformPercentage >= 100 ? 'bg-rose-50 text-rose-600 ring-1 ring-rose-100/50' : ($platformPercentage >= $warnThreshold ? 'bg-amber-50 text-amber-600 ring-1 ring-amber-100/50' : 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50') }}">
                    <span class="material-symbols-outlined">{{ $platformPercentage >= $warnThreshold ? 'warning' : 'speed' }}</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-slate-800 mb-1" style="font-family: var(--font-display);">
                {{ number_format($platformPercentage, 2, '.', '') }} %
            </h3>
            <p class="text-xs font-medium text-slate-500">Persentase Pemakaian</p>
            <div class="mt-4">
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full transition-all {{ $platformPercentage >= 100 ? 'bg-rose-500' : ($platformPercentage >= $warnThreshold ? 'bg-amber-500' : 'bg-emerald-500') }}"
                         style="width: {{ min(100, max(0, $platformPercentage)) }}%;"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Top tenants horizontal bar chart --}}
    <div class="premium-card p-6 animate-fade-slide-up delay-400">
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
            <div>
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Top {{ count($topTenants) }} Tenant berdasarkan Storage
                </h3>
                <p class="text-xs font-medium text-slate-500 mt-1">
                    Bar dihitung relatif terhadap kuota tiap tenant. Warna kuning menandakan ≥ 80% (warning),
                    merah menandakan ≥ 100% (kuota terlampaui).
                </p>
            </div>
            <span class="text-[10px] uppercase tracking-widest font-bold text-slate-400">
                {{ count($topTenants) }} tenant
            </span>
        </header>

        @if (count($topTenants) === 0)
            <p class="text-sm text-slate-500 text-center py-12">
                Belum ada tenant yang menggunakan storage.
            </p>
        @else
            <div class="space-y-3">
                @foreach ($topTenants as $row)
                    @php
                        $tenantId  = (int) $row['tenant_id'];
                        $name      = (string) $row['name'];
                        $bytesUsed = (int) $row['bytes_used'];
                        $bytesQuota = (int) $row['bytes_quota'];
                        $percent   = (float) $row['percentage'];
                        $status    = (string) $row['status'];
                        $badge     = $badgeFor($status);
                        $bar       = $barClassFor($status);
                    @endphp

                    <div class="grid grid-cols-12 items-center gap-3 px-4 py-3 rounded-xl border border-slate-200/70 bg-white/60 hover:bg-white transition-colors"
                         wire:key="storage-row-{{ $tenantId }}">
                        {{-- Tenant identity --}}
                        <div class="col-span-12 md:col-span-3 flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-bold text-sm flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $formatBytes($bytesUsed) }} / {{ $formatBytes($bytesQuota) }}
                                </div>
                            </div>
                        </div>

                        {{-- Horizontal bar --}}
                        <div class="col-span-12 md:col-span-6">
                            <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full {{ $bar }} transition-all"
                                     style="width: {{ min(100, max(0, $percent)) }}%;"></div>
                            </div>
                            <div class="text-[11px] font-bold text-slate-500 mt-1 text-right tabular-nums">
                                {{ number_format($percent, 2, '.', '') }} %
                            </div>
                        </div>

                        {{-- Badge + action --}}
                        <div class="col-span-12 md:col-span-3 flex md:justify-end items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                                @if ($badge['pulsing'])
                                    <span class="w-1.5 h-1.5 rounded-full animate-pulse" style="background-color: {{ $badge['dot'] }};"></span>
                                @else
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $badge['dot'] }};"></span>
                                @endif
                                {{ $badge['label'] }}
                            </span>

                            <button type="button"
                                    wire:click="viewBreakdown({{ $tenantId }})"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:text-emerald-900 hover:bg-emerald-50 transition-colors px-2 py-1 rounded-md">
                                <span class="material-symbols-outlined text-[14px]">expand_content</span>
                                Lihat Detail
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Per-tenant category breakdown modal --}}
    @if ($expandedTenant)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closeBreakdown"></div>

            <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden flex flex-col max-h-[90vh]">
                <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                            Rincian Storage Tenant
                        </h3>
                    </div>
                    <button type="button" wire:click="closeBreakdown"
                            class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg shrink-0"
                            aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </header>

                <div class="px-6 py-5 overflow-y-auto">
                    @php
                        $totalBreakdown = array_sum($breakdown);
                    @endphp

                    <div class="space-y-1 mb-5">
                        <p class="text-xs uppercase tracking-widest font-bold text-slate-400">Tenant</p>
                        <h4 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">
                            {{ $expandedTenant->name }}
                        </h4>
                        <p class="text-xs text-slate-500">
                            Paket
                            <span class="font-semibold uppercase tracking-wider text-slate-700">
                                {{ $expandedTenant->subscription_plan ?? 'free' }}
                            </span>
                            · Total terpakai
                            <span class="font-semibold text-slate-700">{{ $formatBytes($totalBreakdown) }}</span>
                        </p>
                    </div>

                    <div class="space-y-3">
                        @foreach ($breakdownCategories as $key => $meta)
                            @php
                                $bytes = (int) ($breakdown[$key] ?? 0);
                                $share = $totalBreakdown > 0 ? ($bytes / $totalBreakdown) * 100 : 0;
                            @endphp

                            <div class="flex items-center gap-4 px-3 py-2 rounded-lg hover:bg-slate-50 transition-colors">
                                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50 shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">{{ $meta['icon'] }}</span>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-baseline gap-2">
                                        <span class="text-sm font-semibold text-slate-800 truncate">
                                            {{ $meta['label'] }}
                                        </span>
                                        <span class="text-[11px] font-bold text-slate-500 tabular-nums shrink-0">
                                            {{ $formatBytes($bytes) }}
                                            <span class="text-slate-300">·</span>
                                            {{ number_format($share, 1, '.', '') }} %
                                        </span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden mt-1.5">
                                        <div class="h-full bg-emerald-500"
                                             style="width: {{ min(100, max(0, $share)) }}%;"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <footer class="flex justify-end items-center gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                    <button type="button" wire:click="closeBreakdown"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                        Tutup
                    </button>
                </footer>
            </div>
        </div>
    @endif
</div>
