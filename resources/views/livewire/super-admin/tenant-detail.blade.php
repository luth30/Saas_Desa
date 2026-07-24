<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-fade-slide-up">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-bold text-lg flex items-center justify-center shadow-md shrink-0">
                {{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="text-3xl font-bold text-slate-800 tracking-tight truncate"
                    style="font-family: var(--font-display);">
                    {{ $tenant->name }}
                </h2>
                <p class="text-sm text-slate-500 font-medium truncate">
                    {{ $tenant->domain }} · {{ $tenant->kabupaten ?? '—' }}{{ $tenant->provinsi ? ', '.$tenant->provinsi : '' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <x-status-badge :status="$tenant->is_active ? 'active' : 'inactive'"
                            :label="$tenant->is_active ? 'Aktif' : 'Nonaktif'"
                            :pulsing="$tenant->is_active" />

            @if ($tenant->is_active)
                <x-primary-button wire:click="toggleActive"
                                  icon="pause_circle"
                                  variant="secondary">
                    Nonaktifkan
                </x-primary-button>
            @else
                <x-primary-button wire:click="toggleActive"
                                  icon="play_circle"
                                  variant="primary">
                    Aktifkan
                </x-primary-button>
            @endif

            <x-primary-button :href="route('super-admin.tenants.index')"
                              icon="arrow_back"
                              variant="ghost">
                Kembali
            </x-primary-button>
        </div>
    </div>

    @if (session()->has('status'))
        <div class="rounded-xl border border-emerald-200/60 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 animate-fade-slide-up">
            {{ session('status') }}
        </div>
    @endif

    {{-- Overview cards --}}
    <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <x-stat-card label="Populasi"
                     :value="number_format($statistics['population'])"
                     icon="groups"
                     icon-color="emerald"
                     delay="delay-100" />
        <x-stat-card label="UMKM"
                     :value="number_format($statistics['total_umkm'])"
                     icon="storefront"
                     icon-color="amber"
                     delay="delay-200" />
        <x-stat-card label="Laporan Warga"
                     :value="number_format($statistics['total_reports'])"
                     icon="report"
                     icon-color="rose"
                     delay="delay-300" />
        <x-stat-card label="Berita"
                     :value="number_format($statistics['total_news'])"
                     icon="newspaper"
                     icon-color="blue"
                     delay="delay-400" />
        @php
            $bytes = $storage->bytesUsed;
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = 0;
            while ($bytes >= 1024 && $i < count($units) - 1) {
                $bytes /= 1024;
                $i++;
            }
            $storageHuman = number_format($bytes, $i >= 2 ? 2 : 0) . ' ' . $units[$i];
            $storageColor = match ($storage->status) {
                'exceeded' => 'rose',
                'warn' => 'amber',
                default => 'indigo',
            };
        @endphp
        <x-stat-card label="Storage"
                     :value="$storageHuman"
                     :trend="number_format($storage->percentage, 1).'% kuota'"
                     :trend-direction="$storage->status === 'ok' ? 'neutral' : 'down'"
                     icon="storage"
                     :icon-color="$storageColor"
                     delay="delay-500" />
    </section>

    {{-- Activity + admin users --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-premium-card class="lg:col-span-2 animate-fade-slide-up delay-200" :padded="false">
            <header class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                        Umpan Aktivitas
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">10 kejadian terbaru pada tenant ini.</p>
                </div>
                <span class="material-symbols-outlined text-emerald-500">history</span>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentActivity as $log)
                    @php
                        $levelStyles = match ($log->level) {
                            'critical', 'error' => 'bg-rose-50 text-rose-600',
                            'warning' => 'bg-amber-50 text-amber-600',
                            'info' => 'bg-emerald-50 text-emerald-600',
                            default => 'bg-slate-50 text-slate-500',
                        };
                    @endphp
                    <li class="px-6 py-4 flex items-start gap-3">
                        <div class="p-2 rounded-lg {{ $levelStyles }} shrink-0">
                            <span class="material-symbols-outlined text-[18px]">bolt</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-semibold text-slate-800 truncate">{{ $log->action }}</span>
                                <span class="text-[11px] text-slate-400 shrink-0">
                                    {{ optional($log->created_at)->diffForHumans() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $log->message }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-slate-500">
                        <span class="material-symbols-outlined text-[36px] text-slate-300 block mb-2">inbox</span>
                        Belum ada aktivitas tercatat untuk tenant ini.
                    </li>
                @endforelse
            </ul>
        </x-premium-card>

        <x-premium-card class="animate-fade-slide-up delay-300" :padded="false">
            <header class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                        Admin Desa
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $adminUsers->count() }} pengguna admin terdaftar.</p>
                </div>
                <span class="material-symbols-outlined text-emerald-500">shield_person</span>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($adminUsers as $admin)
                    <li class="px-6 py-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 font-bold text-sm flex items-center justify-center shrink-0">
                            {{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-slate-800 text-sm truncate">{{ $admin->name }}</div>
                            <div class="text-xs text-slate-500 truncate">{{ $admin->email }}</div>
                        </div>
                        @if ($admin->is_active)
                            <span class="text-[10px] font-bold text-emerald-600 uppercase">Aktif</span>
                        @else
                            <span class="text-[10px] font-bold text-slate-400 uppercase">Nonaktif</span>
                        @endif
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-slate-500">
                        <span class="material-symbols-outlined text-[36px] text-slate-300 block mb-2">person_off</span>
                        Belum ada admin desa untuk tenant ini.
                    </li>
                @endforelse
            </ul>
        </x-premium-card>
    </div>

    {{-- Tabs --}}
    <x-premium-card class="animate-fade-slide-up delay-400" :padded="false">
        <div class="px-6 pt-5 border-b border-slate-100">
            @php
                $tabs = [
                    'branding' => ['label' => 'Branding', 'icon' => 'palette'],
                    'domain' => ['label' => 'Domain', 'icon' => 'language'],
                    'subscription' => ['label' => 'Langganan', 'icon' => 'payments'],
                    'features' => ['label' => 'Fitur', 'icon' => 'extension'],
                ];
            @endphp
            <nav class="flex flex-wrap gap-1 -mb-px" role="tablist">
                @foreach ($tabs as $key => $meta)
                    @php $isActive = $activeTab === $key; @endphp
                    <button type="button"
                            wire:click="setTab('{{ $key }}')"
                            role="tab"
                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-2 px-4 py-3 text-sm font-semibold border-b-2 transition-colors
                                   {{ $isActive
                                        ? 'border-emerald-500 text-emerald-700'
                                        : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-200' }}">
                        <span class="material-symbols-outlined text-[18px]">{{ $meta['icon'] }}</span>
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </nav>
        </div>

        <div class="p-6">
            @if ($activeTab === 'branding')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl shadow-inner border border-slate-200/80"
                             style="background-color: {{ $tenant->primary_color ?? '#10b981' }};"></div>
                        <div>
                            <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Warna Utama</div>
                            <div class="text-sm font-mono text-slate-800">{{ $tenant->primary_color ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl shadow-inner border border-slate-200/80"
                             style="background-color: {{ $tenant->secondary_color ?? '#059669' }};"></div>
                        <div>
                            <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Warna Sekunder</div>
                            <div class="text-sm font-mono text-slate-800">{{ $tenant->secondary_color ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Hero Title</div>
                        <p class="text-sm text-slate-800">{{ $tenant->hero_title ?? 'Belum diatur' }}</p>
                    </div>
                </div>
            @elseif ($activeTab === 'domain')
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200/80 bg-slate-50/50">
                        <div class="min-w-0">
                            <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Domain Utama</div>
                            <div class="text-sm font-mono text-slate-800 truncate">{{ $tenant->domain }}</div>
                        </div>
                        <x-status-badge status="active" label="Primary" />
                    </div>
                    <p class="text-xs text-slate-500">
                        Manajemen domain custom dan verifikasi DNS dilakukan pada halaman Manajemen Domain.
                    </p>
                </div>
            @elseif ($activeTab === 'subscription')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/50">
                        <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Paket</div>
                        <div class="text-lg font-bold text-slate-800 capitalize">
                            {{ $tenant->subscription_plan ?? 'free' }}
                        </div>
                    </div>
                    <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/50">
                        <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Berakhir</div>
                        <div class="text-sm font-semibold text-slate-800">
                            {{ $tenant->subscription_expires_at
                                ? $tenant->subscription_expires_at->format('d M Y')
                                : 'Tidak terbatas' }}
                        </div>
                    </div>
                    <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/50">
                        <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Status</div>
                        <x-status-badge :status="$tenant->is_active ? 'active' : 'inactive'"
                                        :label="$tenant->is_active ? 'Berlangganan' : 'Nonaktif'" />
                    </div>
                </div>
            @elseif ($activeTab === 'features')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($features as $feature)
                        @php $enabled = ($enabledFeatures[$feature] ?? false) === true; @endphp
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200/80 bg-slate-50/50">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-800 capitalize">
                                    {{ str_replace('_', ' ', $feature) }}
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $feature }}</div>
                            </div>
                            <x-status-badge :status="$enabled ? 'active' : 'inactive'"
                                            :label="$enabled ? 'Aktif' : 'Nonaktif'" />
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 mt-4">
                    Toggle fitur dikelola pada halaman Manajemen Fitur (matrix tenant × fitur).
                </p>
            @endif
        </div>
    </x-premium-card>
</div>
