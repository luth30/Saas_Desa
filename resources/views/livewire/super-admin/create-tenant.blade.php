<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Tambah Desa
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Lengkapi data desa dan akun admin awal untuk mulai onboarding.
            </p>
        </div>

        <x-primary-button :href="route('super-admin.tenants.index')"
                          icon="arrow_back"
                          variant="secondary">
            Kembali
        </x-primary-button>
    </div>

    <form wire:submit="submit" class="space-y-6">
        {{-- Tenant identity --}}
        <x-premium-card class="animate-fade-slide-up delay-100">
            <div class="mb-5">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Identitas Desa
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Nama, slug unik, dan domain utama yang dipakai warga mengakses website.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <x-form-input name="name" label="Nama Desa" wire:model="name" required />
                <x-form-input name="slug"
                              label="Slug"
                              wire:model="slug"
                              hint="Hanya huruf kecil, angka, dan tanda hubung."
                              required />
                <div class="md:col-span-2">
                    <x-form-input name="domain"
                                  label="Domain"
                                  wire:model="domain"
                                  placeholder="desa-sukamaju.smartvillage.id"
                                  required />
                </div>
                <x-form-input name="kabupaten" label="Kabupaten" wire:model="kabupaten" />
                <x-form-input name="provinsi" label="Provinsi" wire:model="provinsi" />
            </div>
        </x-premium-card>

        {{-- Branding + plan --}}
        <x-premium-card class="animate-fade-slide-up delay-200">
            <div class="mb-5">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Branding &amp; Paket
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Warna utama dan paket awal — fitur akan otomatis disesuaikan dengan plan.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <x-form-input name="primary_color"
                              label="Warna Utama"
                              wire:model="primary_color"
                              placeholder="#10b981" />
                <x-form-input name="secondary_color"
                              label="Warna Sekunder"
                              wire:model="secondary_color"
                              placeholder="#059669" />
                <div class="flex flex-col gap-1.5">
                    <label for="subscription_plan"
                           class="text-xs font-semibold text-slate-700 tracking-wide">
                        Paket Langganan
                        <span class="text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <select id="subscription_plan"
                            wire:model="subscription_plan"
                            class="w-full px-4 py-2.5 rounded-xl border bg-white text-sm text-slate-800 outline-none
                                   border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        <option value="free">Free</option>
                        <option value="starter">Starter</option>
                        <option value="enterprise">Enterprise</option>
                    </select>
                    @error('subscription_plan')
                        <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-premium-card>

        {{-- Initial admin desa user --}}
        <x-premium-card class="animate-fade-slide-up delay-300">
            <div class="mb-5">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Admin Desa Awal
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Akun ini menjadi admin pertama tenant dan dapat menambah pengguna lain nanti.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <x-form-input name="admin_name" label="Nama Admin" wire:model="admin_name" required />
                <x-form-input name="admin_email"
                              label="Email Admin"
                              type="email"
                              wire:model="admin_email"
                              required />
                <div class="md:col-span-2">
                    <x-form-input name="admin_password"
                                  label="Password Awal"
                                  type="password"
                                  wire:model="admin_password"
                                  hint="Minimal 8 karakter — admin dapat mengganti setelah login."
                                  required />
                </div>
            </div>
        </x-premium-card>

        <div class="flex justify-end gap-3">
            <x-primary-button :href="route('super-admin.tenants.index')" variant="ghost">
                Batal
            </x-primary-button>
            <x-primary-button type="submit" icon="check" variant="primary">
                Simpan Desa
            </x-primary-button>
        </div>
    </form>
</div>
