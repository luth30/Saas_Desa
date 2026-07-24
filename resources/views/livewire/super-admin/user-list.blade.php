<div>
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Manajemen User
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Daftar seluruh pengguna di seluruh tenant. Kelola peran, status, dan reset password.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <x-primary-button icon="person_add" wire:click="openCreate">
                Tambah User
            </x-primary-button>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session()->has('user-list-flash'))
        <div class="rounded-2xl border border-emerald-200/60 bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 flex items-center gap-2 animate-fade-slide-up"
             role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('user-list-flash') }}
        </div>
    @endif

    @if (session()->has('user-list-error'))
        <div class="rounded-2xl border border-rose-200/60 bg-rose-50 px-5 py-3 text-sm font-medium text-rose-700 flex items-center gap-2 animate-fade-slide-up"
             role="alert">
            <span class="material-symbols-outlined text-[18px]">error</span>
            {{ session('user-list-error') }}
        </div>
    @endif

    {{-- Toolbar: filters + search --}}
    <x-premium-card class="animate-fade-slide-up delay-100">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <label for="user-search" class="text-xs font-semibold text-slate-700 tracking-wide">
                    Cari nama atau email
                </label>
                <div class="relative mt-1.5">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">
                        search
                    </span>
                    <input id="user-search"
                           type="search"
                           wire:model.live.debounce.300ms="search"
                           placeholder="cari user..."
                           class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="filter-role" class="text-xs font-semibold text-slate-700 tracking-wide">
                    Filter peran
                </label>
                <select id="filter-role"
                        wire:model.live="roleFilter"
                        class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <label for="filter-tenant" class="text-xs font-semibold text-slate-700 tracking-wide">
                    Filter tenant
                </label>
                <select id="filter-tenant"
                        wire:model.live="tenantFilter"
                        class="w-full mt-1.5 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                    <option value="">Semua tenant</option>
                    <option value="platform">Platform (tanpa tenant)</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-1 flex justify-end">
                <button type="button"
                        wire:click="$set('search', '')"
                        wire:click.prevent="$set('roleFilter', ''); $set('tenantFilter', ''); $set('search', '')"
                        class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline-offset-2 hover:underline">
                    Reset
                </button>
            </div>
        </div>
    </x-premium-card>

    {{-- User table --}}
    <x-data-table delay="delay-200">
        <x-slot:head>
            <th>User</th>
            <th>Peran</th>
            <th>Tenant</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
        </x-slot:head>

        <x-slot:body>
            @forelse ($users as $user)
                <tr wire:key="user-{{ $user->id }}">
                    {{-- Avatar + name + email --}}
                    <td>
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="shrink-0 w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-bold flex items-center justify-center text-sm shadow-sm"
                                 aria-hidden="true">
                                {{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-800 truncate">
                                    {{ $user->name }}
                                </div>
                                <div class="text-xs text-slate-500 truncate">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>

                    {{-- Role --}}
                    <td>
                        <span class="text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-md">
                            {{ $roles[$user->role] ?? $user->role }}
                        </span>
                    </td>

                    {{-- Tenant or "Platform" --}}
                    <td class="text-sm text-slate-700">
                        @if ($user->tenant)
                            <div class="flex flex-col">
                                <span class="font-medium">{{ $user->tenant->name }}</span>
                                <span class="text-xs text-slate-500">{{ $user->tenant->domain ?? '' }}</span>
                            </div>
                        @else
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200/50 px-2 py-1 rounded-md">
                                Platform
                            </span>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td>
                        @if ($user->is_active)
                            <x-status-badge status="active" label="Aktif" />
                        @else
                            <x-status-badge status="inactive" label="Nonaktif" />
                        @endif
                    </td>

                    {{-- Actions --}}
                    <td class="text-right">
                        <div class="inline-flex items-center gap-2"
                             x-data="{ open: false }"
                             @click.outside="open = false">
                            <button type="button"
                                    @click="open = !open"
                                    class="p-2 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-colors"
                                    aria-haspopup="true"
                                    :aria-expanded="open">
                                <span class="material-symbols-outlined text-[20px]">more_vert</span>
                            </button>

                            <div x-show="open"
                                 x-transition.opacity
                                 x-cloak
                                 class="absolute right-8 z-20 mt-2 w-52 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden text-left"
                                 role="menu">
                                <button type="button"
                                        wire:click="sendPasswordReset({{ $user->id }})"
                                        @click="open = false"
                                        class="w-full px-4 py-2.5 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 flex items-center gap-2"
                                        role="menuitem">
                                    <span class="material-symbols-outlined text-[18px]">lock_reset</span>
                                    Reset password
                                </button>

                                @if ($user->is_active)
                                    <button type="button"
                                            wire:click="deactivateUser({{ $user->id }})"
                                            wire:confirm="Nonaktifkan user {{ $user->name }}? Sesi aktifnya akan diakhiri."
                                            @click="open = false"
                                            class="w-full px-4 py-2.5 text-sm text-rose-700 hover:bg-rose-50 flex items-center gap-2"
                                            role="menuitem">
                                        <span class="material-symbols-outlined text-[18px]">block</span>
                                        Nonaktifkan
                                    </button>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center py-12 text-sm text-slate-500">
                        <div class="flex flex-col items-center gap-2">
                            <span class="material-symbols-outlined text-[32px] text-slate-300">group_off</span>
                            Tidak ada user yang cocok dengan filter saat ini.
                        </div>
                    </td>
                </tr>
            @endforelse
        </x-slot:body>

        <x-slot:footer>
            <div class="flex items-center justify-between gap-4">
                <div class="text-xs text-slate-500">
                    Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}
                    dari {{ $users->total() }} user
                </div>
                <div>{{ $users->links() }}</div>
            </div>
        </x-slot:footer>
    </x-data-table>

    {{-- Create user modal --}}
    @if ($showCreate)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4"
             role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
                 wire:click="closeCreate"></div>

            <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden">
                <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800"
                            style="font-family: var(--font-display);">
                            Tambah User Baru
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Super admin tidak memerlukan tenant. Admin desa dan warga wajib memilih tenant.
                        </p>
                    </div>
                    <button type="button"
                            wire:click="closeCreate"
                            class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg"
                            aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </header>

                <form wire:submit="createUser" class="px-6 py-5 space-y-4">
                    <x-form-input
                        name="form.name"
                        label="Nama lengkap"
                        wire:model="form.name"
                        required />

                    <x-form-input
                        name="form.email"
                        type="email"
                        label="Email"
                        wire:model="form.email"
                        required />

                    <x-form-input
                        name="form.password"
                        type="password"
                        label="Password awal"
                        hint="Minimal 8 karakter. User dapat mengganti setelah login pertama."
                        wire:model="form.password"
                        required />

                    <div class="flex flex-col gap-1.5">
                        <label for="form-role" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Peran <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <select id="form-role"
                                wire:model.live="form.role"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form.role')
                            <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tenant select hidden when role is super_admin --}}
                    @if ($form['role'] !== \App\Services\AuthService::ROLE_SUPER_ADMIN)
                        <div class="flex flex-col gap-1.5">
                            <label for="form-tenant" class="text-xs font-semibold text-slate-700 tracking-wide">
                                Tenant <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <select id="form-tenant"
                                    wire:model="form.tenant_id"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                                <option value="">Pilih tenant…</option>
                                @foreach ($tenants as $tenant)
                                    <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                                @endforeach
                            </select>
                            @error('form.tenant_id')
                                <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-form-input
                            name="form.nik"
                            label="NIK (opsional)"
                            hint="16 digit angka. Wajib unik per tenant."
                            wire:model="form.nik" />
                    @endif

                    <footer class="flex justify-end items-center gap-3 pt-4 border-t border-slate-100 -mx-6 -mb-5 px-6 py-4 bg-slate-50/60">
                        <x-primary-button type="button" variant="ghost" wire:click="closeCreate">
                            Batal
                        </x-primary-button>
                        <x-primary-button type="submit" icon="check">
                            Simpan
                        </x-primary-button>
                    </footer>
                </form>
            </div>
        </div>
    @endif
</div>
