<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Galeri Foto</h2>
        <button wire:click="create"
                class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                style="background-color: var(--tenant-primary);">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah Foto
        </button>
    </div>

    {{-- Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit Galeri' : 'Tambah Galeri' }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Judul</label>
                        <input type="text" wire:model="title"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('title') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                        <select wire:model="category"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                            <option value="umum">Umum</option>
                            <option value="pembangunan">Pembangunan</option>
                            <option value="kegiatan">Kegiatan</option>
                            <option value="wisata">Wisata</option>
                            <option value="budaya">Budaya</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Gambar</label>
                    <input type="file" wire:model="newImage" accept="image/png,image/jpeg,image/heic"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB.</p>
                    @error('newImage') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror

                    {{-- Image Preview --}}
                    @if($newImage)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Preview:</p>
                            <img src="{{ $newImage->temporaryUrl() }}" alt="Preview" class="w-32 h-32 object-cover rounded-xl border border-slate-200">
                        </div>
                    @elseif($existingImage)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Gambar saat ini:</p>
                            <img src="{{ $existingImage }}" alt="Current" class="w-32 h-32 object-cover rounded-xl border border-slate-200">
                        </div>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                    <textarea wire:model="description" rows="3"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Urutan</label>
                        <input type="number" wire:model="sort_order"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="is_published" class="rounded border-slate-300">
                            <span class="text-sm text-slate-700">Terbitkan</span>
                        </label>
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

    {{-- Gallery Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @if($galleries->count() > 0)
            @foreach($galleries as $gallery)
                <div class="premium-card overflow-hidden group">
                    <div class="aspect-video bg-slate-100 relative overflow-hidden">
                        <img src="{{ $gallery->image }}" alt="{{ $gallery->title }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                             onerror="this.style.display='none'">
                        @if(!$gallery->is_published)
                            <div class="absolute top-2 left-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Draft</span>
                            </div>
                        @endif
                    </div>
                    <div class="p-4">
                        <h4 class="font-medium text-slate-800 text-sm truncate">{{ $gallery->title }}</h4>
                        <p class="text-xs text-slate-500 mt-1">{{ ucfirst($gallery->category) }}</p>
                        <div class="flex items-center gap-1 mt-3">
                            <button wire:click="edit({{ $gallery->id }})"
                                    class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                <span class="material-symbols-outlined text-[16px]">edit</span>
                            </button>
                            <button wire:click="delete({{ $gallery->id }})"
                                    wire:confirm="Yakin ingin menghapus foto ini?"
                                    class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                <span class="material-symbols-outlined text-[16px]">delete</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="col-span-full text-center py-12 text-slate-400">
                <span class="material-symbols-outlined text-[40px] mb-2">photo_library</span>
                <p class="text-sm">Belum ada foto di galeri</p>
            </div>
        @endif
    </div>

    @if($galleries->hasPages())
        <div class="mt-6">
            {{ $galleries->links() }}
        </div>
    @endif
</div>
