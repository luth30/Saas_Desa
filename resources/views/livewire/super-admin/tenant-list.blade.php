<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Tenant Desa
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Daftar semua desa terdaftar pada platform DesaEtam.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <x-status-badge status="active"
                            :label="'Total: '.$tenants->total().' desa'"
                            :pulsing="false" />
            <x-primary-button :href="route('super-admin.tenants.create')"
                              icon="add"
                              variant="primary">
                Tambah Desa
            </x-primary-button>
        </div>
    </div>

    {{-- Search bar --}}
    <x-premium-card class="animate-fade-slide-up delay-100">
        <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Cari berdasarkan nama, slug, atau domain..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/60 border border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all text-sm placeholder:text-slate-400 font-medium">
        </div>
    </x-premium-card>

    @if (session()->has('status'))
        <div class="rounded-xl border border-emerald-200/60 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 animate-fade-slide-up">
            {{ session('status') }}
        </div>
    @endif

    {{-- Tenants table --}}
    <x-data-table delay="delay-200">
        <x-slot:head>
            <th>Desa</th>
            <th>Domain</th>
            <th>Wilayah</th>
            <th>Paket</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
        </x-slot:head>

        <x-slot:body>
            @forelse ($tenants as $tenant)
                @php
                    $initial = mb_strtoupper(mb_substr($tenant->name, 0, 1));
                    $statusKey = $tenant->is_active ? 'active' : 'inactive';
                    $statusLabel = $tenant->is_active ? 'Aktif' : 'Nonaktif';
                @endphp
                <tr wire:key="tenant-{{ $tenant->id }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-bold text-sm flex items-center justify-center shadow-sm">
                                {{ $initial }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $tenant->name }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $tenant->slug }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="font-medium text-slate-700 truncate max-w-[18rem]">{{ $tenant->domain }}</div>
                    </td>
                    <td>
                        <div class="text-sm text-slate-700">
                            {{ $tenant->kabupaten ?? '—' }}
                        </div>
                        <div class="text-[11px] text-slate-500">
                            {{ $tenant->provinsi ?? '' }}
                        </div>
                    </td>
                    <td>
                        <span class="inline-flex text-[11px] font-bold uppercase tracking-wide px-2.5 py-1 rounded-md
                                     {{ match ($tenant->subscription_plan) {
                                            'enterprise' => 'bg-indigo-50 text-indigo-700 border border-indigo-200/50',
                                            'starter' => 'bg-blue-50 text-blue-700 border border-blue-200/50',
                                            default => 'bg-slate-50 text-slate-600 border border-slate-200/50',
                                        } }}">
                            {{ ucfirst($tenant->subscription_plan ?? 'free') }}
                        </span>
                    </td>
                    <td>
                        <x-status-badge :status="$statusKey" :label="$statusLabel" :pulsing="$tenant->is_active" />
                    </td>
                    <td class="text-right">
                        <a href="{{ route('super-admin.tenants.show', $tenant) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:text-emerald-600 hover:bg-emerald-50 px-3 py-1.5 rounded-lg transition-colors">
                            <span class="material-symbols-outlined text-[16px]">visibility</span>
                            Detail
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-sm text-slate-500 py-12">
                        <span class="material-symbols-outlined text-[36px] text-slate-300 block mb-2">inbox</span>
                        Tidak ada desa yang cocok dengan pencarian.
                    </td>
                </tr>
            @endforelse
        </x-slot:body>

        <x-slot:footer>
            {{ $tenants->links() }}
        </x-slot:footer>
    </x-data-table>
</div>
