<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Product Panel --}}
    @if($productUmkmId)
        <div class="premium-card p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-slate-800" style="font-family: var(--font-display);">Produk UMKM</h3>
                <div class="flex items-center gap-2">
                    <button wire:click="createProduct"
                            class="px-3 py-2 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-1"
                            style="background-color: var(--tenant-primary);">
                        <span class="material-symbols-outlined text-[16px]">add</span>
                        Tambah Produk
                    </button>
                    <button wire:click="closeProducts"
                            class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition-all">
                        Tutup
                    </button>
                </div>
            </div>

            @if($showProductForm)
                <div class="bg-slate-50 rounded-xl p-4 mb-4">
                    <form wire:submit="saveProduct" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Produk</label>
                                <input type="text" wire:model="product_name"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                @error('product_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Harga (Rp)</label>
                                <input type="number" wire:model="product_price"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                @error('product_price') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                            <textarea wire:model="product_description" rows="2"
                                      class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Foto Produk</label>
                            <input type="file" wire:model="newProductImage" accept="image/png,image/jpeg,image/heic"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB.</p>
                            @error('newProductImage') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror

                            {{-- Product Image Preview --}}
                            @if($newProductImage)
                                <div class="mt-2">
                                    <img src="{{ $newProductImage->temporaryUrl() }}" alt="Preview" class="w-16 h-16 object-cover rounded-lg border border-slate-200">
                                </div>
                            @elseif($existingProductImage)
                                <div class="mt-2">
                                    <img src="{{ $existingProductImage }}" alt="Current" class="w-16 h-16 object-cover rounded-lg border border-slate-200">
                                </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="product_is_available" class="rounded border-slate-300">
                                <span class="text-sm text-slate-700">Tersedia</span>
                            </label>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-white text-sm font-semibold transition-all"
                                    style="background-color: var(--tenant-primary);">
                                Simpan Produk
                            </button>
                            <button type="button" wire:click="cancelProduct"
                                    class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition-all">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Products list --}}
            @if(count($products) > 0)
                <div class="space-y-2">
                    @foreach($products as $product)
                        <div class="flex items-center justify-between p-3 rounded-lg bg-white border border-slate-100">
                            <div>
                                <span class="font-medium text-slate-700 text-sm">{{ $product->name }}</span>
                                <span class="text-slate-500 text-sm ml-2">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                @if(!$product->is_available)
                                    <span class="ml-2 inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-rose-50 text-rose-600">Habis</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1">
                                <button wire:click="editProduct({{ $product->id }})"
                                        class="p-1 rounded hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                    <span class="material-symbols-outlined text-[16px]">edit</span>
                                </button>
                                <button wire:click="deleteProduct({{ $product->id }})"
                                        wire:confirm="Yakin ingin menghapus produk ini?"
                                        class="p-1 rounded hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                    <span class="material-symbols-outlined text-[16px]">delete</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-400 text-center py-4">Belum ada produk</p>
            @endif
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Daftar UMKM</h2>
        <button wire:click="create"
                class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                style="background-color: var(--tenant-primary);">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah UMKM
        </button>
    </div>

    {{-- UMKM Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit UMKM' : 'Tambah UMKM Baru' }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama UMKM</label>
                        <input type="text" wire:model="name"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('name') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pemilik</label>
                        <input type="text" wire:model="owner_name"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('owner_name') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">No. WhatsApp</label>
                        <input type="text" wire:model="phone"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                               placeholder="08123456789">
                        @error('phone') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                        <select wire:model="category"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                            <option value="makanan">Makanan</option>
                            <option value="kerajinan">Kerajinan</option>
                            <option value="jasa">Jasa</option>
                            <option value="pertanian">Pertanian</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                    <textarea wire:model="description" rows="3"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <input type="text" wire:model="address"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Logo / Foto UMKM</label>
                    <input type="file" wire:model="newLogo" accept="image/png,image/jpeg,image/heic"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-xs text-slate-400 mt-1">Format: PNG, JPG, HEIC. Maks 5MB.</p>
                    @error('newLogo') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror

                    {{-- Logo Preview --}}
                    @if($newLogo)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Preview:</p>
                            <img src="{{ $newLogo->temporaryUrl() }}" alt="Preview" class="w-24 h-24 object-cover rounded-xl border border-slate-200">
                        </div>
                    @elseif($existingLogo)
                        <div class="mt-3">
                            <p class="text-xs text-slate-500 mb-1">Logo saat ini:</p>
                            <img src="{{ $existingLogo }}" alt="Current" class="w-24 h-24 object-cover rounded-xl border border-slate-200">
                        </div>
                    @endif
                </div>
                <div class="flex items-center gap-3">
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

    {{-- Table --}}
    <div class="premium-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50">
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pemilik</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Kategori</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Produk</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($umkms->count() > 0)
                        @foreach($umkms as $umkm)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4 font-medium text-slate-700">{{ $umkm->name }}</td>
                                <td class="py-3 px-4 text-slate-600">{{ $umkm->owner_name }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($umkm->category) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $umkm->products_count }}</td>
                                <td class="py-3 px-4">
                                    @if($umkm->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-500 border border-slate-200">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="showProducts({{ $umkm->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors"
                                                title="Produk">
                                            <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                                        </button>
                                        <button wire:click="edit({{ $umkm->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors"
                                                title="Edit">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <button wire:click="delete({{ $umkm->id }})"
                                                wire:confirm="Yakin ingin menghapus UMKM ini?"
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
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">storefront</span>
                                <p class="text-sm">Belum ada UMKM terdaftar</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($umkms->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $umkms->links() }}
            </div>
        @endif
    </div>
</div>
