<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="premium-card p-6">
        <h2 class="text-xl font-bold text-slate-800 mb-6" style="font-family: var(--font-display);">Pengaturan Branding</h2>

        <form wire:submit="save" class="space-y-6">
            {{-- Colors --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Warna Primer</label>
                    <div class="flex items-center gap-3">
                        <input type="color" wire:model="primary_color"
                               class="w-10 h-10 rounded-lg border border-slate-200 cursor-pointer">
                        <input type="text" wire:model="primary_color"
                               class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm font-mono"
                               placeholder="#10b981">
                    </div>
                    @error('primary_color') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Warna Sekunder</label>
                    <div class="flex items-center gap-3">
                        <input type="color" wire:model="secondary_color"
                               class="w-10 h-10 rounded-lg border border-slate-200 cursor-pointer">
                        <input type="text" wire:model="secondary_color"
                               class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm font-mono"
                               placeholder="#059669">
                    </div>
                    @error('secondary_color') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Logo --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Logo</label>
                <input type="file" wire:model="newLogo" accept="image/png,image/jpeg,image/heic"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB. Kosongkan untuk menggunakan nama desa sebagai teks.</p>
                @error('newLogo') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror

                {{-- Logo Preview --}}
                @if($newLogo)
                    <div class="mt-3">
                        <p class="text-xs text-slate-500 mb-1">Preview:</p>
                        <img src="{{ $newLogo->temporaryUrl() }}" alt="Preview" class="h-16 object-contain rounded-lg border border-slate-200 p-1">
                    </div>
                @elseif($existingLogo)
                    <div class="mt-3">
                        <p class="text-xs text-slate-500 mb-1">Logo saat ini:</p>
                        <img src="{{ $existingLogo }}" alt="Current Logo" class="h-16 object-contain rounded-lg border border-slate-200 p-1">
                    </div>
                @endif
            </div>

            {{-- Hero --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Judul Hero</label>
                    <input type="text" wire:model="hero_title"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                           placeholder="Selamat Datang di Desa Kami">
                    @error('hero_title') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">URL Video Hero</label>
                    <input type="text" wire:model="hero_video"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                           placeholder="https://youtube.com/...">
                    @error('hero_video') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Navbar Config --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Konfigurasi Navbar (JSON)</label>
                <textarea wire:model="navbar_config" rows="6"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm font-mono"
                          placeholder='[{"label": "Beranda", "url": "/"}, {"label": "Berita", "url": "/berita"}]'></textarea>
                <p class="text-xs text-slate-400 mt-1">Format: array JSON dengan objek {label, url}. Maksimal 10 link. Kosongkan untuk navbar default.</p>
                @error('navbar_config') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
            </div>

            {{-- Preview --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <h4 class="text-sm font-semibold text-slate-700 mb-3">Preview Warna</h4>
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-xl shadow-sm border border-slate-200" style="background-color: {{ $primary_color }};"></div>
                    <div class="w-16 h-16 rounded-xl shadow-sm border border-slate-200" style="background-color: {{ $secondary_color }};"></div>
                    <div class="text-sm text-slate-600">
                        <p>Primer: <span class="font-mono">{{ $primary_color }}</span></p>
                        <p>Sekunder: <span class="font-mono">{{ $secondary_color }}</span></p>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all"
                        style="background-color: var(--tenant-primary);">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
