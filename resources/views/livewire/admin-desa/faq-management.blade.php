<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">FAQ / Chatbot</h2>
        <button wire:click="create"
                class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                style="background-color: var(--tenant-primary);">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah FAQ
        </button>
    </div>

    {{-- Form --}}
    @if($showForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingId ? 'Edit FAQ' : 'Tambah FAQ Baru' }}
            </h3>
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pertanyaan</label>
                    <input type="text" wire:model="question"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                           placeholder="Bagaimana cara mengurus surat keterangan?">
                    @error('question') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jawaban</label>
                    <textarea wire:model="answer" rows="4"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                              placeholder="Untuk mengurus surat keterangan, silakan..."></textarea>
                    @error('answer') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                        <select wire:model="category"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                            <option value="umum">Umum</option>
                            <option value="layanan">Layanan</option>
                            <option value="administrasi">Administrasi</option>
                            <option value="kesehatan">Kesehatan</option>
                            <option value="pendidikan">Pendidikan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keywords (pisahkan dengan koma)</label>
                        <input type="text" wire:model="keywords"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"
                               placeholder="surat, keterangan, administrasi">
                    </div>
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
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pertanyaan</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Kategori</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Hits</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($faqs->count() > 0)
                        @foreach($faqs as $faq)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4 font-medium text-slate-700">{{ Str::limit($faq->question, 60) }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($faq->category) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ number_format($faq->hit_count) }}</td>
                                <td class="py-3 px-4">
                                    @if($faq->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-500 border border-slate-200">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button wire:click="edit({{ $faq->id }})"
                                                class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <button wire:click="delete({{ $faq->id }})"
                                                wire:confirm="Yakin ingin menghapus FAQ ini?"
                                                class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">smart_toy</span>
                                <p class="text-sm">Belum ada FAQ</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($faqs->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $faqs->links() }}
            </div>
        @endif
    </div>
</div>
