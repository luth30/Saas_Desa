<div>
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Manajemen Domain
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Pasang custom domain untuk tenant, verifikasi DNS langsung, dan pantau status SSL.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <x-primary-button
                icon="add"
                wire:click="openAddModal">
                Tambah Domain
            </x-primary-button>
        </div>
    </div>

    @if (session('domain-status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200/70 px-4 py-3 text-sm text-emerald-700 flex items-center gap-2 animate-fade-slide-up">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('domain-status') }}
        </div>
    @endif

    {{-- DNS expectations panel (Requirement 15.3) --}}
    <x-glass-panel class="animate-fade-slide-up delay-100">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-emerald-50 rounded-2xl text-emerald-600 ring-1 ring-emerald-100/50 shrink-0">
                <span class="material-symbols-outlined text-[24px]">dns</span>
            </div>
            <div class="flex-1">
                <h3 class="text-base font-bold text-slate-800 mb-1"
                    style="font-family: var(--font-display);">
                    Konfigurasi DNS yang diperlukan
                </h3>
                <p class="text-sm text-slate-500 mb-4">
                    Mintakan ke pengelola DNS desa untuk membuat salah satu record berikut, lalu klik <strong>Verify DNS</strong> pada baris domain.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-200/70 bg-white/70 px-4 py-3">
                        <div class="text-[10px] uppercase tracking-wider font-bold text-slate-500 mb-1">A Record</div>
                        <div class="font-mono text-sm text-slate-800 break-all">{{ $expectedARecord ?: '—' }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200/70 bg-white/70 px-4 py-3">
                        <div class="text-[10px] uppercase tracking-wider font-bold text-slate-500 mb-1">CNAME Record</div>
                        <div class="font-mono text-sm text-slate-800 break-all">{{ $expectedCname ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </x-glass-panel>

    {{-- Domain list table (Requirement 15.1) --}}
    <x-data-table
        title="Daftar Domain Tenant"
        description="Total {{ $domains->total() }} domain terdaftar"
        delay="delay-200">

        <x-slot:head>
            <th>Domain</th>
            <th>Tenant</th>
            <th>SSL</th>
            <th>DNS</th>
            <th class="text-right">Aksi</th>
        </x-slot:head>

        <x-slot:body>
            @forelse ($domains as $domain)
                @php
                    $result = $verificationResults[$domain->id] ?? null;
                @endphp

                <tr wire:key="domain-{{ $domain->id }}">
                    <td>
                        <div class="font-semibold text-slate-800 break-all">{{ $domain->domain }}</div>
                        @if ($domain->is_primary)
                            <span class="text-[10px] uppercase tracking-wider font-bold text-emerald-600 mt-1 inline-block">
                                Domain utama
                            </span>
                        @endif
                    </td>

                    <td>
                        <div class="font-medium text-slate-700">
                            {{ $domain->tenant?->name ?? '—' }}
                        </div>
                        @if ($domain->tenant?->domain)
                            <div class="text-xs text-slate-500 break-all">{{ $domain->tenant->domain }}</div>
                        @endif
                    </td>

                    <td>
                        @if ($domain->ssl_active)
                            <x-status-badge status="active" label="SSL Aktif" />
                        @else
                            <x-status-badge status="inactive" label="SSL Belum Aktif" />
                        @endif
                    </td>

                    <td>
                        @if ($domain->dns_verified)
                            <x-status-badge status="active" label="DNS Verified" :pulsing="true" />
                            @if ($domain->verified_at)
                                <div class="text-[11px] text-slate-500 mt-1">
                                    {{ $domain->verified_at->diffForHumans() }}
                                </div>
                            @endif
                        @else
                            <x-status-badge status="setup" label="Belum Verified" />
                        @endif

                        {{-- Last verification result detail --}}
                        @if ($result)
                            @if ($result['verified'])
                                <div class="text-[11px] text-emerald-600 mt-2 flex items-start gap-1">
                                    <span class="material-symbols-outlined text-[14px]">check</span>
                                    Verifikasi DNS berhasil.
                                </div>
                            @else
                                <div class="text-[11px] text-rose-600 mt-2 flex items-start gap-1">
                                    <span class="material-symbols-outlined text-[14px] shrink-0">error</span>
                                    <span class="break-words">{{ $result['message'] ?? 'Verifikasi DNS gagal.' }}</span>
                                </div>
                            @endif
                        @endif
                    </td>

                    <td class="text-right">
                        <div class="inline-flex items-center gap-2">
                            <button type="button"
                                    wire:click="verify({{ $domain->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="verify({{ $domain->id }})"
                                    @class([
                                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all',
                                        'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100',
                                    ])>
                                <span wire:loading.remove
                                      wire:target="verify({{ $domain->id }})"
                                      class="material-symbols-outlined text-[14px]">verified</span>
                                <span wire:loading
                                      wire:target="verify({{ $domain->id }})"
                                      class="material-symbols-outlined text-[14px] animate-spin">progress_activity</span>
                                <span wire:loading.remove wire:target="verify({{ $domain->id }})">Verify DNS</span>
                                <span wire:loading wire:target="verify({{ $domain->id }})">Memverifikasi…</span>
                            </button>

                            <button type="button"
                                    x-data
                                    @click="$dispatch('open-modal', 'detach-domain-{{ $domain->id }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200/70 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold transition-all">
                                <span class="material-symbols-outlined text-[14px]">delete</span>
                                Hapus
                            </button>
                        </div>

                        {{-- Detach confirmation modal --}}
                        <x-modal :name="'detach-domain-' . $domain->id"
                                 title="Hapus Domain"
                                 max-width="md">
                            <p class="text-sm text-slate-600 leading-relaxed">
                                Apakah Anda yakin ingin menghapus domain
                                <strong class="text-slate-800 break-all">{{ $domain->domain }}</strong>?
                                Pengunjung yang mengakses domain ini tidak akan lagi diarahkan ke tenant
                                <strong class="text-slate-800">{{ $domain->tenant?->name }}</strong>.
                            </p>

                            <x-slot:footer>
                                <x-primary-button variant="ghost"
                                                  x-on:click="$dispatch('close-modal', 'detach-domain-{{ $domain->id }}')">
                                    Batal
                                </x-primary-button>
                                <button type="button"
                                        wire:click="detach({{ $domain->id }})"
                                        x-on:click="$dispatch('close-modal', 'detach-domain-{{ $domain->id }}')"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-rose-600 text-white font-semibold text-sm shadow-sm hover:bg-rose-500 hover:-translate-y-0.5 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                    Ya, hapus
                                </button>
                            </x-slot:footer>
                        </x-modal>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-12">
                        <div class="flex flex-col items-center gap-2 text-slate-500">
                            <span class="material-symbols-outlined text-[36px] text-slate-300">domain_disabled</span>
                            <p class="text-sm font-medium">Belum ada domain terdaftar.</p>
                            <p class="text-xs">Klik <strong>Tambah Domain</strong> untuk memasang custom domain ke tenant.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </x-slot:body>

        @if ($domains->hasPages())
            <x-slot:footer>
                {{ $domains->links() }}
            </x-slot:footer>
        @endif
    </x-data-table>

    {{-- Add domain modal (Requirement 15.2) --}}
    <div x-data="{ open: @entangle('showAddModal') }"
         x-show="open"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[100] flex items-center justify-center p-4">

        <div x-show="open"
             x-transition.opacity
             @click="$wire.closeAddModal()"
             class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        <div x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden"
             role="dialog" aria-modal="true">

            <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-bold text-slate-800"
                        style="font-family: var(--font-display);">
                        Tambah Domain Baru
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pasang custom domain ke tenant. Setelah ditambahkan, lakukan verifikasi DNS.
                    </p>
                </div>
                <button type="button"
                        wire:click="closeAddModal"
                        class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg"
                        aria-label="Tutup">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </header>

            <form wire:submit.prevent="addDomain" class="px-6 py-5 space-y-4 text-sm">
                <div class="flex flex-col gap-1.5">
                    <label for="add-domain-tenant"
                           class="text-xs font-semibold text-slate-700 tracking-wide">
                        Tenant
                        <span class="text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <select id="add-domain-tenant"
                            wire:model="tenantId"
                            @class([
                                'w-full px-4 py-2.5 rounded-xl border bg-white text-sm text-slate-800 transition-all outline-none',
                                'border-rose-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20' => $errors->has('tenantId'),
                                'border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20' => ! $errors->has('tenantId'),
                            ])>
                        <option value="">Pilih tenant…</option>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}">{{ $tenant->name }} — {{ $tenant->domain }}</option>
                        @endforeach
                    </select>
                    @error('tenantId')
                        <p class="text-[11px] font-medium text-rose-600 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">error</span>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <x-form-input
                    name="newDomain"
                    label="Domain"
                    placeholder="contoh: desa-sukamaju.id"
                    wire:model="newDomain"
                    hint="Masukkan tanpa http:// atau https://"
                    required />
            </form>

            <footer class="flex justify-end items-center gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                <x-primary-button variant="ghost" wire:click="closeAddModal">
                    Batal
                </x-primary-button>
                <x-primary-button icon="add" wire:click="addDomain">
                    Tambahkan
                </x-primary-button>
            </footer>
        </div>
    </div>
</div>
