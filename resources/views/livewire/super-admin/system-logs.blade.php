<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Log Sistem
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Audit aktivitas platform: login, perubahan tenant, langganan, fitur, broadcast, dan kegagalan sistem.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" wire:click="export"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors">
                <span class="material-symbols-outlined text-[18px]">download</span>
                Export CSV
            </button>
        </div>
    </div>

    {{-- Filter toolbar --}}
    <div class="premium-card p-5 animate-fade-slide-up delay-100">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            {{-- Search --}}
            <div class="md:col-span-3">
                <label for="log-search" class="text-xs font-semibold text-slate-700 tracking-wide">
                    Cari pesan / aksi
                </label>
                <div class="relative mt-1.5">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">search</span>
                    <input id="log-search" type="search" wire:model.live.debounce.300ms="search"
                           placeholder="cth: login.failed, tenant.created"
                           class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                </div>
            </div>

            {{-- Level --}}
            <div class="md:col-span-2">
                <label for="filter-level" class="text-xs font-semibold text-slate-700 tracking-wide">Level</label>
                <select id="filter-level" wire:model.live="level"
                        class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                    <option value="">Semua level</option>
                    @foreach ($levels as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Tenant --}}
            <div class="md:col-span-3">
                <label for="filter-tenant" class="text-xs font-semibold text-slate-700 tracking-wide">Tenant</label>
                <select id="filter-tenant" wire:model.live="tenantId"
                        class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                    <option value="">Semua tenant</option>
                    <option value="platform">Platform (tanpa tenant)</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- User id --}}
            <div class="md:col-span-1">
                <label for="filter-user" class="text-xs font-semibold text-slate-700 tracking-wide">User ID</label>
                <input id="filter-user" type="number" min="1" wire:model.live.debounce.500ms="userId"
                       placeholder="—"
                       class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
            </div>

            {{-- From date --}}
            <div class="md:col-span-1">
                <label for="filter-from" class="text-xs font-semibold text-slate-700 tracking-wide">Dari</label>
                <input id="filter-from" type="date" wire:model.live="fromDate"
                       class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
            </div>

            {{-- To date --}}
            <div class="md:col-span-1">
                <label for="filter-to" class="text-xs font-semibold text-slate-700 tracking-wide">Sampai</label>
                <input id="filter-to" type="date" wire:model.live="toDate"
                       class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
            </div>

            {{-- Reset --}}
            <div class="md:col-span-1 flex justify-end">
                <button type="button" wire:click="resetFilters"
                        class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline-offset-2 hover:underline">
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- Log table --}}
    <div class="premium-card p-0 overflow-hidden animate-fade-slide-up delay-200">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/70">
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Level</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Tenant</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">User</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pesan</th>
                        <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($logs->count() > 0)
                        @foreach ($logs as $log)
                            @php
                                $levelPalette = match ($log->level) {
                                    'debug'    => ['bg' => 'bg-slate-100',   'text' => 'text-slate-700',   'dot' => '#94a3b8'],
                                    'info'     => ['bg' => 'bg-sky-50',      'text' => 'text-sky-700',     'dot' => '#0ea5e9'],
                                    'warning'  => ['bg' => 'bg-amber-50',    'text' => 'text-amber-700',   'dot' => '#f59e0b'],
                                    'error'    => ['bg' => 'bg-rose-50',     'text' => 'text-rose-700',    'dot' => '#f43f5e'],
                                    'critical' => ['bg' => 'bg-rose-100',    'text' => 'text-rose-800',    'dot' => '#e11d48'],
                                    default    => ['bg' => 'bg-slate-100',   'text' => 'text-slate-700',   'dot' => '#94a3b8'],
                                };
                            @endphp
                            <tr wire:key="log-{{ $log->id }}"
                                wire:click="viewDetail({{ $log->id }})"
                                class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors cursor-pointer">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-slate-800">
                                            {{ optional($log->created_at)->diffForHumans() }}
                                        </span>
                                        <span class="text-[11px] text-slate-500">
                                            {{ optional($log->created_at)->format('d M Y H:i:s') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm uppercase tracking-wider {{ $levelPalette['bg'] }} {{ $levelPalette['text'] }} border-transparent">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $levelPalette['dot'] }};"></span>
                                        {{ $log->level }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm text-slate-700">
                                    @if ($log->tenant)
                                        <span class="font-medium">{{ $log->tenant->name }}</span>
                                    @else
                                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200/50 px-2 py-1 rounded-md">
                                            Platform
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-sm text-slate-700">
                                    @if ($log->user)
                                        <div class="flex flex-col">
                                            <span class="font-medium truncate max-w-[160px]">{{ $log->user->name }}</span>
                                            <span class="text-[11px] text-slate-500 truncate max-w-[160px]">{{ $log->user->email }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <code class="text-[11px] font-mono text-slate-700 bg-slate-100 px-2 py-1 rounded-md">
                                        {{ $log->action }}
                                    </code>
                                </td>
                                <td class="py-3 px-4 text-sm text-slate-700 max-w-md">
                                    <div class="truncate" title="{{ $log->message }}">
                                        {{ $log->message }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <span class="material-symbols-outlined text-slate-400 hover:text-emerald-600 text-[20px]">
                                        chevron_right
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7" class="text-center py-12 text-sm text-slate-500">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="material-symbols-outlined text-[32px] text-slate-300">inbox</span>
                                    Tidak ada log yang cocok dengan filter saat ini.
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="flex items-center justify-between gap-4 px-4 py-3 border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}
                    dari {{ $logs->total() }} entri
                </div>
                <div>{{ $logs->links() }}</div>
            </div>
        @endif
    </div>

    {{-- Detail panel --}}
    @if ($selected)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4"
             role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
                 wire:click="closeDetail"></div>

            <div class="relative w-full max-w-3xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden flex flex-col max-h-[90vh]">
                <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100">
                    <div class="min-w-0">
                        <div class="flex items-center gap-3 mb-1">
                            <h3 class="text-lg font-bold text-slate-800 truncate"
                                style="font-family: var(--font-display);">
                                Detail Log #{{ $selected->id }}
                            </h3>
                            @php
                                $detailLevelPalette = match ($selected->level) {
                                    'debug'    => ['bg' => 'bg-slate-100',   'text' => 'text-slate-700'],
                                    'info'     => ['bg' => 'bg-sky-50',      'text' => 'text-sky-700'],
                                    'warning'  => ['bg' => 'bg-amber-50',    'text' => 'text-amber-700'],
                                    'error'    => ['bg' => 'bg-rose-50',     'text' => 'text-rose-700'],
                                    'critical' => ['bg' => 'bg-rose-100',    'text' => 'text-rose-800'],
                                    default    => ['bg' => 'bg-slate-100',   'text' => 'text-slate-700'],
                                };
                            @endphp
                            <span class="text-[11px] px-2.5 py-1 rounded-md font-bold uppercase tracking-wider {{ $detailLevelPalette['bg'] }} {{ $detailLevelPalette['text'] }}">
                                {{ $selected->level }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            {{ optional($selected->created_at)->format('d M Y H:i:s') }}
                            &middot;
                            <code class="font-mono text-[11px] text-slate-700">{{ $selected->action }}</code>
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetail"
                            class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg shrink-0"
                            aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </header>

                <div class="px-6 py-5 overflow-y-auto space-y-5">
                    <div>
                        <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Pesan</h4>
                        <p class="text-sm text-slate-800 leading-relaxed">{{ $selected->message }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
                        <div>
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Tenant</div>
                            <div class="text-sm font-medium text-slate-800 mt-0.5">
                                {{ $selected->tenant?->name ?? 'Platform' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">User</div>
                            <div class="text-sm font-medium text-slate-800 mt-0.5">
                                @if ($selected->user)
                                    {{ $selected->user->name }}
                                    <span class="block text-[11px] text-slate-500">{{ $selected->user->email }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">IP Address</div>
                            <div class="text-sm font-medium text-slate-800 mt-0.5">
                                {{ $selected->ip_address ?? '—' }}
                            </div>
                        </div>
                    </div>

                    @php
                        $context = $selected->context ?? [];
                        $stackTrace = $context['trace'] ?? $context['stack_trace'] ?? null;
                    @endphp

                    @if (!empty($context))
                        <div class="pt-4 border-t border-slate-100">
                            <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Payload (context)
                            </h4>
                            <pre class="text-[12px] font-mono leading-relaxed text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-4 overflow-x-auto whitespace-pre-wrap break-words">{{ json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    @endif

                    @if ($stackTrace)
                        <div class="pt-4 border-t border-slate-100">
                            <h4 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Stack trace
                            </h4>
                            <pre class="text-[11px] font-mono leading-relaxed text-rose-700 bg-rose-50/40 border border-rose-100 rounded-xl p-4 overflow-x-auto whitespace-pre-wrap break-words">{{ is_string($stackTrace) ? $stackTrace : json_encode($stackTrace, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                </div>

                <footer class="flex justify-end items-center gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                    <button type="button" wire:click="closeDetail"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                        Tutup
                    </button>
                </footer>
            </div>
        </div>
    @endif
</div>
