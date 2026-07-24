@php
    /**
     * @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $tenants
     * @var array<string, array{name: string, price_idr: int, features: array<int, string>}> $plans
     * @var \App\Contracts\Services\SubscriptionServiceInterface $subscriptions
     */
@endphp

<div class="space-y-6">
    {{-- Page header (Requirement 12.7 — consistent with other Super Admin pages) --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Langganan Tenant
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Kelola paket, masa berlaku, dan status langganan setiap desa.
            </p>
        </div>
    </div>

    {{-- Subscriptions table (Requirement 16.2) --}}
    <x-data-table
        title="Daftar Langganan"
        description="Tenant yang akan habis lebih dulu ditampilkan di atas."
        delay="delay-100"
        wire:key="subscription-table-page-{{ $tenants->currentPage() }}">

        <x-slot:head>
            <th>Tenant</th>
            <th>Paket</th>
            <th>Masa Berlaku</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
        </x-slot:head>

        <x-slot:body>
            @forelse ($tenants as $tenant)
                @php
                    /** @var \App\Models\Tenant $tenant */
                    $isExpired = $subscriptions->isExpired($tenant);
                    $isExpiringSoon = ! $isExpired && $subscriptions->isExpiringSoon($tenant);

                    if ($isExpired) {
                        $badgeStatus = 'critical';
                        $badgeLabel = 'Expired';
                    } elseif ($isExpiringSoon) {
                        $badgeStatus = 'warning';
                        $badgeLabel = 'Expiring Soon';
                    } else {
                        $badgeStatus = 'active';
                        $badgeLabel = 'Active';
                    }

                    $planKey = $tenant->subscription_plan ?? 'free';
                    $planLabel = $plans[$planKey]['name'] ?? \Illuminate\Support\Str::title($planKey);
                @endphp

                <tr wire:key="subscription-row-{{ $tenant->id }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-bold text-sm flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $tenant->name }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $tenant->domain }}</div>
                            </div>
                        </div>
                    </td>

                    <td>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md
                                     bg-slate-100 text-slate-700 border border-slate-200/60">
                            {{ $planLabel }}
                        </span>
                    </td>

                    <td class="text-slate-600">
                        @if ($tenant->subscription_expires_at)
                            <div class="font-medium text-slate-800">
                                {{ \Illuminate\Support\Carbon::parse($tenant->subscription_expires_at)->format('d M Y') }}
                            </div>
                            <div class="text-[11px] text-slate-400">
                                {{ \Illuminate\Support\Carbon::parse($tenant->subscription_expires_at)->diffForHumans() }}
                            </div>
                        @else
                            <span class="text-slate-400">Tanpa batas</span>
                        @endif
                    </td>

                    <td>
                        <x-status-badge
                            :status="$badgeStatus"
                            :label="$badgeLabel"
                            :pulsing="$isExpired || $isExpiringSoon" />
                    </td>

                    <td class="text-right">
                        <div class="inline-flex items-center gap-2">
                            <x-primary-button
                                variant="secondary"
                                icon="autorenew"
                                wire:click="startPlanChange({{ $tenant->id }})">
                                Ubah Paket
                            </x-primary-button>

                            <x-primary-button
                                variant="primary"
                                icon="event_repeat"
                                wire:click="startExtend({{ $tenant->id }})">
                                Perpanjang
                            </x-primary-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-slate-500 py-10">
                        Belum ada tenant yang terdaftar.
                    </td>
                </tr>
            @endforelse
        </x-slot:body>

        @if ($tenants->hasPages())
            <x-slot:footer>
                {{ $tenants->links() }}
            </x-slot:footer>
        @endif
    </x-data-table>

    {{-- Change-plan modal (Requirement 16.2 + 19.5 — feature flag defaults applied by SubscriptionService) --}}
    <x-modal name="change-plan" title="Ubah Paket Langganan" max-width="md">
        <p class="text-sm text-slate-500 mb-4">
            Memilih paket baru akan otomatis menerapkan default fitur sesuai paket dan menghapus cache tenant.
        </p>

        <div class="flex flex-col gap-1.5">
            <label for="newPlan" class="text-xs font-semibold text-slate-700 tracking-wide">
                Paket <span class="text-rose-500" aria-hidden="true">*</span>
            </label>
            <select
                id="newPlan"
                wire:model="newPlan"
                @class([
                    'w-full px-4 py-2.5 rounded-xl border bg-white text-sm text-slate-800 transition-all outline-none',
                    'border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20' => ! $errors->has('newPlan'),
                    'border-rose-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20' => $errors->has('newPlan'),
                ])>
                <option value="">Pilih paket…</option>
                @foreach ($plans as $key => $plan)
                    <option value="{{ $key }}">
                        {{ $plan['name'] }}
                        @if ($plan['price_idr'] > 0)
                            — Rp{{ number_format($plan['price_idr'], 0, ',', '.') }}/bln
                        @else
                            — Gratis
                        @endif
                    </option>
                @endforeach
            </select>

            @error('newPlan')
                <p class="text-[11px] font-medium text-rose-600 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">error</span>
                    {{ $message }}
                </p>
            @enderror
        </div>

        <x-slot:footer>
            <x-primary-button variant="ghost" x-on:click="open = false">Batal</x-primary-button>
            <x-primary-button
                wire:click="changePlan({{ $editingTenantId ?? 'null' }}, $wire.newPlan)"
                :disabled="$editingTenantId === null">
                Simpan Paket
            </x-primary-button>
        </x-slot:footer>
    </x-modal>

    {{-- Extend modal (Requirement 16.3) --}}
    <x-modal name="extend-subscription" title="Perpanjang Langganan" max-width="md">
        <p class="text-sm text-slate-500 mb-4">
            Masa berlaku akan ditambahkan ke tanggal kedaluwarsa saat ini. Tenant yang sudah expired akan dimulai dari hari ini.
        </p>

        <x-form-input
            name="extendDays"
            label="Durasi (hari)"
            type="number"
            min="1"
            max="3650"
            wire:model="extendDays"
            hint="Default 30 hari."
            required />

        <x-slot:footer>
            <x-primary-button variant="ghost" x-on:click="open = false">Batal</x-primary-button>
            <x-primary-button
                icon="event_repeat"
                wire:click="extend({{ $editingTenantId ?? 'null' }}, $wire.extendDays)"
                :disabled="$editingTenantId === null">
                Perpanjang
            </x-primary-button>
        </x-slot:footer>
    </x-modal>
</div>
