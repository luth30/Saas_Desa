<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Statistik Desa</h2>
        <div class="flex items-center gap-3">
            <select wire:model.live="selectedYear"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                @php $currentYear = (int) date('Y'); @endphp
                @for($y = $currentYear; $y >= $currentYear - 5; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
            <button wire:click="create"
                    class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                    style="background-color: var(--tenant-primary);">
                <span class="material-symbols-outlined text-[18px]">add</span>
                Tambah Data
            </button>
        </div>
    </div>

    {{-- Current Year Stats Summary --}}
    @if($currentStat)
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="premium-card p-4 text-center">
                <span class="material-symbols-outlined text-[28px] mb-1" style="color: var(--tenant-primary);">groups</span>
                <p class="text-2xl font-bold text-slate-800">{{ number_format($currentStat->total_population) }}</p>
                <p class="text-xs text-slate-500 mt-1">Penduduk</p>
            </div>
            <div class="premium-card p-4 text-center">
                <span class="material-symbols-outlined text-[28px] mb-1" style="color: var(--tenant-primary);">family_restroom</span>
                <p class="text-2xl font-bold text-slate-800">{{ number_format($currentStat->total_families) }}</p>
                <p class="text-xs text-slate-500 mt-1">Kepala Keluarga</p>
            </div>
            <div class="premium-card p-4 text-center">
                <span class="material-symbols-outlined text-[28px] mb-1" style="color: var(--tenant-primary);">home</span>
                <p class="text-2xl font-bold text-slate-800">{{ $currentStat->total_rt }}</p>
                <p class="text-xs text-slate-500 mt-1">RT</p>
            </div>
            <div class="premium-card p-4 text-center">
                <span class="material-symbols-outlined text-[28px] mb-1" style="color: var(--tenant-primary);">holiday_village</span>
                <p class="text-2xl font-bold text-slate-800">{{ $currentStat->total_rw }}</p>
                <p class="text-xs text-slate-500 mt-1">RW</p>
            </div>
            <div class="premium-card p-4 text-center">
                <span class="material-symbols-outlined text-[28px] mb-1" style="color: var(--tenant-primary);">storefront</span>
                <p class="text-2xl font-bold text-slate-800">{{ number_format($currentStat->total_umkm) }}</p>
                <p class="text-xs text-slate-500 mt-1">UMKM</p>
            </div>
        </div>
    @endif

    {{-- Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit Statistik' : 'Tambah Statistik Tahun ' . $selectedYear }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Penduduk</label>
                        <input type="number" wire:model="total_population" min="0"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_population') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah KK</label>
                        <input type="number" wire:model="total_families" min="0"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_families') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah UMKM</label>
                        <input type="number" wire:model="total_umkm" min="0"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_umkm') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah RT</label>
                        <input type="number" wire:model="total_rt" min="0"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_rt') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah RW</label>
                        <input type="number" wire:model="total_rw" min="0"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_rw') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all"
                            style="background-color: var(--tenant-primary);">
                        {{ $editingId ? 'Perbarui' : 'Simpan' }}
                    </button>
                    <button type="button" wire:click="cancel"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition-all">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Statistics History Table --}}
    <div class="premium-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Tahun</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Penduduk</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">KK</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">RT</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">RW</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">UMKM</th>
                        <th class="text-right px-4 py-3 font-semibold text-slate-600">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($statistics->count() > 0)
                        @foreach($statistics as $stat)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $stat->year }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ number_format($stat->total_population) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ number_format($stat->total_families) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $stat->total_rt }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $stat->total_rw }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ number_format($stat->total_umkm) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="edit({{ $stat->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">edit</span>
                                        </button>
                                        <button wire:click="delete({{ $stat->id }})"
                                                wire:confirm="Yakin ingin menghapus data statistik tahun {{ $stat->year }}?"
                                                class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">bar_chart</span>
                                <p class="text-sm">Belum ada data statistik</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
