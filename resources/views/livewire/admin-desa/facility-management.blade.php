<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Fasilitas Umum</h2>
        <button wire:click="create"
                class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                style="background-color: var(--tenant-primary);">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah Fasilitas
        </button>
    </div>

    {{-- Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit Fasilitas' : 'Tambah Fasilitas' }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Fasilitas</label>
                        <input type="text" wire:model="name"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('name') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tipe</label>
                        <select wire:model="type"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                            <option value="kesehatan">Kesehatan</option>
                            <option value="pendidikan">Pendidikan</option>
                            <option value="ibadah">Ibadah</option>
                            <option value="olahraga">Olahraga</option>
                            <option value="pemerintahan">Pemerintahan</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        @error('type') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                    <textarea wire:model="description" rows="3"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                    @error('description') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <input type="text" wire:model="address"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                    @error('address') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Latitude</label>
                        <input type="text" wire:model="latitude" placeholder="-1.234567"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('latitude') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Longitude</label>
                        <input type="text" wire:model="longitude" placeholder="116.123456"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('longitude') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Telepon</label>
                        <input type="text" wire:model="phone" placeholder="08xx-xxxx-xxxx"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('phone') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jam Operasional</label>
                        <input type="text" wire:model="operating_hours_text" placeholder="Senin-Jumat 08:00-16:00"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        <p class="text-xs text-slate-400 mt-1">Contoh: Senin-Jumat 08:00-16:00</p>
                        @error('operating_hours_text') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Gambar</label>
                        <input type="file" wire:model="newImage" accept="image/png,image/jpeg,image/heic"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB.</p>
                        @error('newImage') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror

                        {{-- Image Preview --}}
                        @if($newImage)
                            <div class="mt-2">
                                <img src="{{ $newImage->temporaryUrl() }}" alt="Preview" class="w-20 h-20 object-cover rounded-lg border border-slate-200">
                            </div>
                        @elseif($existingImage)
                            <div class="mt-2">
                                <img src="{{ $existingImage }}" alt="Current" class="w-20 h-20 object-cover rounded-lg border border-slate-200">
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex items-center pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300">
                        <span class="text-sm text-slate-700">Aktif</span>
                    </label>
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

    {{-- Facilities Table --}}
    <div class="premium-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Nama</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Tipe</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Alamat</th>
                        <th class="text-left px-4 py-3 font-semibold text-slate-600">Telepon</th>
                        <th class="text-center px-4 py-3 font-semibold text-slate-600">Status</th>
                        <th class="text-right px-4 py-3 font-semibold text-slate-600">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($facilities->count() > 0)
                        @foreach($facilities as $facility)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if($facility->image)
                                            <img src="{{ $facility->image }}" alt="{{ $facility->name }}"
                                                 class="w-10 h-10 rounded-lg object-cover"
                                                 onerror="this.style.display='none'">
                                        @else
                                            <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-[18px] text-slate-400">location_city</span>
                                            </div>
                                        @endif
                                        <span class="font-medium text-slate-800">{{ $facility->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($facility->type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 max-w-[200px] truncate">{{ $facility->address ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $facility->phone ?? '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if($facility->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-500 border border-slate-200">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="edit({{ $facility->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">edit</span>
                                        </button>
                                        <button wire:click="delete({{ $facility->id }})"
                                                wire:confirm="Yakin ingin menghapus fasilitas ini?"
                                                class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">location_city</span>
                                <p class="text-sm">Belum ada data fasilitas</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    @if($facilities->hasPages())
        <div class="mt-6">
            {{ $facilities->links() }}
        </div>
    @endif
</div>
