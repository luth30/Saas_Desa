{{--
    Super Admin "Manajemen Fitur" — Feature Flag Matrix (Requirement 19.1, 19.2, 19.3).

    Rows  : every tenant (sorted by name).
    Cols  : the feature catalog returned by FeatureFlagService::listFeatures().
    Cells : a toggle wired to wire:click="toggle($tenant->id, '$feature')".

    The header above each feature column shows a "default in" pill listing the
    subscription plans that include the feature by default, so operators can
    spot whether a tenant has been granted/revoked something outside its plan.
--}}
@php
    $featureLabels = [
        'chatbot' => 'Chatbot Desa',
        'marketplace_umkm' => 'Marketplace UMKM',
        'advanced_analytics' => 'Analitik Lanjutan',
        'custom_domain' => 'Custom Domain',
        'white_label_branding' => 'White-label Branding',
        'api_access' => 'API Access',
    ];

    $featureIcons = [
        'chatbot' => 'smart_toy',
        'marketplace_umkm' => 'storefront',
        'advanced_analytics' => 'analytics',
        'custom_domain' => 'language',
        'white_label_branding' => 'palette',
        'api_access' => 'api',
    ];

    /**
     * Lookup which plans include a feature by default. Used to render the
     * small "default in" hint under each column header.
     */
    $defaultPlansFor = function (string $feature) use ($planDefaults): array {
        $plans = [];
        foreach ($planDefaults as $plan => $features) {
            if (in_array($feature, $features, true)) {
                $plans[] = $plan;
            }
        }
        return $plans;
    };
@endphp

<div>
    {{-- Page heading --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Manajemen Fitur
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Aktifkan atau matikan fitur per tenant. Perubahan langsung memperbarui
                <code class="text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">features_enabled</code>
                dan menginvalidasi cache tenant.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-500">
                {{ count($features) }} fitur · {{ $matrix->count() }} tenant
            </span>
        </div>
    </div>

    {{-- Matrix --}}
    <x-data-table
        title="Tenants × Fitur"
        description="Klik sel untuk mengubah status fitur. Hijau = aktif, abu-abu = nonaktif."
        delay="delay-100"
        class="mt-6"
        wire:key="feature-matrix-table"
    >
        <x-slot:head>
            <th class="min-w-[220px]">Tenant</th>
            @foreach ($features as $feature)
                @php
                    $plans = $defaultPlansFor($feature);
                @endphp
                <th class="text-center">
                    <div class="flex flex-col items-center gap-1">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-emerald-600 text-[16px]">
                                {{ $featureIcons[$feature] ?? 'extension' }}
                            </span>
                            <span>{{ $featureLabels[$feature] ?? $feature }}</span>
                        </span>
                        @if (! empty($plans))
                            <span class="inline-flex items-center gap-1 text-[9px] font-bold text-slate-400 normal-case tracking-normal">
                                @foreach ($plans as $plan)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $plan }}
                                    </span>
                                @endforeach
                            </span>
                        @endif
                    </div>
                </th>
            @endforeach
        </x-slot:head>

        <x-slot:body>
            @forelse ($matrix as $row)
                @php
                    /** @var \App\Models\Tenant $tenant */
                    $tenant = $row['tenant'];
                    $cells = $row['features'];
                @endphp
                <tr wire:key="row-{{ $tenant->id }}">
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-white font-bold text-sm">
                                {{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $tenant->name }}</div>
                                <div class="text-xs text-slate-500 truncate">
                                    {{ $tenant->domain }}
                                    <span class="text-slate-300">·</span>
                                    <span class="uppercase tracking-wider text-[10px] font-bold text-slate-400">
                                        {{ $tenant->subscription_plan }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </td>
                    @foreach ($features as $feature)
                        @php
                            $enabled = (bool) ($cells[$feature] ?? false);
                        @endphp
                        <td class="text-center" wire:key="cell-{{ $tenant->id }}-{{ $feature }}">
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $enabled ? 'true' : 'false' }}"
                                aria-label="Toggle {{ $featureLabels[$feature] ?? $feature }} untuk {{ $tenant->name }}"
                                wire:click="toggle({{ $tenant->id }}, '{{ $feature }}')"
                                wire:loading.attr="disabled"
                                @class([
                                    'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500/40',
                                    'bg-emerald-500 border-emerald-600' => $enabled,
                                    'bg-slate-200 border-slate-300' => ! $enabled,
                                ])
                            >
                                <span
                                    @class([
                                        'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out',
                                        'translate-x-5' => $enabled,
                                        'translate-x-0.5' => ! $enabled,
                                    ])
                                    style="margin-top: 1px;"
                                ></span>
                            </button>
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($features) + 1 }}" class="text-center text-sm text-slate-500 py-8">
                        Belum ada tenant terdaftar.
                    </td>
                </tr>
            @endforelse
        </x-slot:body>
    </x-data-table>
</div>
