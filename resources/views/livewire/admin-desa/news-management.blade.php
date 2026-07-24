<div>
    {{-- Flash Messages --}}
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Daftar Berita</h2>
        <button wire:click="create"
                class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                style="background-color: var(--tenant-primary);">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah Berita
        </button>
    </div>

    {{-- Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit Berita' : 'Buat Berita Baru' }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Judul</label>
                    <input type="text" wire:model="title"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                    @error('title') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Ringkasan</label>
                    <input type="text" wire:model="excerpt"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                    @error('excerpt') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Konten</label>
                    <textarea wire:model="content" rows="6"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                    @error('content') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                    <select wire:model="category"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        <option value="umum">Umum</option>
                        <option value="pembangunan">Pembangunan</option>
                        <option value="kesehatan">Kesehatan</option>
                        <option value="pendidikan">Pendidikan</option>
                        <option value="sosial">Sosial</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Gambar Utama</label>
                    <input type="file" wire:model="newFeaturedImage" accept="image/png,image/jpeg,image/heic"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB.</p>
                    @error('newFeaturedImage') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror

                    {{-- Image Preview --}}
                    @if($newFeaturedImage)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Preview:</p>
                            <img src="{{ $newFeaturedImage->temporaryUrl() }}" alt="Preview" class="w-40 h-24 object-cover rounded-xl border border-slate-200">
                        </div>
                    @elseif($existingFeaturedImage)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Gambar saat ini:</p>
                            <img src="{{ $existingFeaturedImage }}" alt="Current" class="w-40 h-24 object-cover rounded-xl border border-slate-200">
                        </div>
                    @endif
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

    {{-- Table --}}
    <div class="premium-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50">
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Judul</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Kategori</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Views</th>
                        <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($newsList->count() > 0)
                        @foreach($newsList as $news)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4 font-medium text-slate-700">{{ Str::limit($news->title, 50) }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($news->category) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($news->is_published)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Terbit</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">Draft</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ number_format($news->views_count) }}</td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="togglePublish({{ $news->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors"
                                                title="{{ $news->is_published ? 'Unpublish' : 'Publish' }}">
                                            <span class="material-symbols-outlined text-[18px]">{{ $news->is_published ? 'unpublished' : 'publish' }}</span>
                                        </button>
                                        <button wire:click="edit({{ $news->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors"
                                                title="Edit">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <button wire:click="delete({{ $news->id }})"
                                                wire:confirm="Yakin ingin menghapus berita ini?"
                                                class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors"
                                                title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">article</span>
                                <p class="text-sm">Belum ada berita</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($newsList->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $newsList->links() }}
            </div>
        @endif
    </div>
</div>
