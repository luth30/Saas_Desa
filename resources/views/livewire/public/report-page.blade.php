<div class="min-h-screen bg-gradient-to-b from-gray-50 to-white">
    {{-- Page Header --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6">
        <div class="text-center mb-2" x-data="scrollReveal" x-ref="el">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-50 text-blue-700 text-xs font-medium mb-4">
                <span class="material-symbols-outlined text-[16px]">campaign</span>
                Layanan Pengaduan Masyarakat
            </div>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 font-[Sora]">Laporan Warga</h1>
            <p class="mt-3 text-gray-500 max-w-2xl mx-auto">
                Sampaikan laporan, keluhan, atau aspirasi Anda kepada pemerintah desa. Tidak perlu login — cukup isi formulir di bawah.
            </p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        @if($submitted)
            {{-- Success Confirmation --}}
            <div class="max-w-lg mx-auto" x-data="scrollReveal" x-ref="el">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8 md:p-10 text-center">
                    <div class="w-16 h-16 mx-auto mb-5 rounded-full bg-emerald-100 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[32px] text-emerald-600">check_circle</span>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 font-[Sora] mb-2">Laporan Terkirim!</h2>
                    <p class="text-gray-500 mb-6">Terima kasih atas laporan Anda. Tim desa akan segera menindaklanjuti.</p>

                    {{-- Tracking Code --}}
                    @if($trackingCode)
                        <div class="bg-gray-50 rounded-xl p-4 mb-6 border border-gray-100">
                            <p class="text-xs text-gray-500 mb-1">Kode Pelacakan Anda</p>
                            <p class="text-lg font-mono font-bold text-gray-900 tracking-wider">{{ $trackingCode }}</p>
                            <p class="text-xs text-gray-400 mt-2">Simpan kode ini untuk melacak status laporan Anda</p>
                        </div>
                    @endif

                    <button wire:click="newReport"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-white font-semibold shadow-sm hover:shadow-md transition-all duration-200"
                            style="background-color: var(--primary-color);">
                        <span class="material-symbols-outlined text-[20px]">add</span>
                        Buat Laporan Baru
                    </button>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                {{-- Report Form (Left Column) --}}
                <div class="lg:col-span-2" x-data="scrollReveal" x-ref="el">
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        {{-- Form Header --}}
                        <div class="px-6 md:px-8 py-5 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
                            <h2 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[22px]" style="color: var(--primary-color);">edit_note</span>
                                Buat Laporan Baru
                            </h2>
                            <p class="text-sm text-gray-400 mt-1">Isi formulir di bawah dengan lengkap</p>
                        </div>

                        <form wire:submit="submit" class="p-6 md:p-8 space-y-6">
                            {{-- Reporter Info Section --}}
                            <div class="space-y-4">
                                <div class="flex items-center gap-2 text-sm font-medium text-gray-700 mb-3">
                                    <span class="material-symbols-outlined text-[18px] text-gray-400">person</span>
                                    Informasi Pelapor
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {{-- Reporter Name --}}
                                    <div>
                                        <label for="reporter_name" class="block text-sm font-medium text-gray-700 mb-1.5">
                                            Nama Lengkap <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text"
                                               id="reporter_name"
                                               wire:model="reporter_name"
                                               placeholder="Masukkan nama Anda"
                                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm">
                                        @error('reporter_name')
                                            <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">error</span>
                                                {{ $message }}
                                            </p>
                                        @enderror
                                    </div>
                                    {{-- Reporter Phone --}}
                                    <div>
                                        <label for="reporter_phone" class="block text-sm font-medium text-gray-700 mb-1.5">
                                            No. Telepon <span class="text-gray-400 text-xs font-normal">(opsional)</span>
                                        </label>
                                        <input type="tel"
                                               id="reporter_phone"
                                               wire:model="reporter_phone"
                                               placeholder="08xxxxxxxxxx"
                                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm">
                                        @error('reporter_phone')
                                            <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">error</span>
                                                {{ $message }}
                                            </p>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Divider --}}
                            <div class="border-t border-gray-100"></div>

                            {{-- Report Details Section --}}
                            <div class="space-y-4">
                                <div class="flex items-center gap-2 text-sm font-medium text-gray-700 mb-3">
                                    <span class="material-symbols-outlined text-[18px] text-gray-400">description</span>
                                    Detail Laporan
                                </div>

                                {{-- Title --}}
                                <div>
                                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Judul Laporan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           id="title"
                                           wire:model="title"
                                           placeholder="Contoh: Jalan rusak di RT 03"
                                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm">
                                    @error('title')
                                        <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">error</span>
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                {{-- Category --}}
                                <div>
                                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Kategori <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <select id="category"
                                                wire:model="category"
                                                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm appearance-none bg-white pr-10">
                                            <option value="">Pilih kategori laporan...</option>
                                            @foreach($categories as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <span class="material-symbols-outlined text-[20px] text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">expand_more</span>
                                    </div>
                                    @error('category')
                                        <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">error</span>
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                {{-- Description --}}
                                <div>
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Deskripsi <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea id="description"
                                              wire:model="description"
                                              rows="4"
                                              placeholder="Jelaskan detail laporan Anda secara lengkap..."
                                              class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm resize-none"></textarea>
                                    <div class="flex justify-between mt-1">
                                        @error('description')
                                            <p class="text-xs text-rose-600 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">error</span>
                                                {{ $message }}
                                            </p>
                                        @enderror
                                        <p class="text-xs text-gray-400 ml-auto">Maks. 2000 karakter</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Divider --}}
                            <div class="border-t border-gray-100"></div>

                            {{-- Photo Upload Section --}}
                            <div class="space-y-4">
                                <div class="flex items-center gap-2 text-sm font-medium text-gray-700 mb-3">
                                    <span class="material-symbols-outlined text-[18px] text-gray-400">photo_camera</span>
                                    Foto Pendukung
                                    <span class="text-xs text-gray-400 font-normal">(maks. 3 foto, 2MB per foto)</span>
                                </div>

                                <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 hover:border-blue-300 transition-colors text-center"
                                     x-data="{ dragging: false }"
                                     x-on:dragover.prevent="dragging = true"
                                     x-on:dragleave.prevent="dragging = false"
                                     x-on:drop.prevent="dragging = false"
                                     x-bind:class="dragging ? 'border-blue-400 bg-blue-50' : ''">
                                    <span class="material-symbols-outlined text-[40px] text-gray-300 mb-2">cloud_upload</span>
                                    <p class="text-sm text-gray-500 mb-2">Seret foto ke sini atau</p>
                                    <label for="photo-upload" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">attach_file</span>
                                        Pilih File
                                    </label>
                                    <input type="file"
                                           id="photo-upload"
                                           wire:model="photos"
                                           multiple
                                           accept="image/jpeg,image/jpg,image/png,image/webp"
                                           class="hidden">
                                    <p class="mt-3 text-xs text-gray-400">Format: JPG, PNG, WebP. Maks 2MB per foto.</p>
                                </div>

                                {{-- Photo Previews --}}
                                @if(count($photos) > 0)
                                    <div class="flex flex-wrap gap-3 mt-3">
                                        @foreach($photos as $index => $photo)
                                            <div class="relative group rounded-xl overflow-hidden border border-gray-200 shadow-sm">
                                                <img src="{{ $photo->temporaryUrl() }}"
                                                     alt="Preview {{ $index + 1 }}"
                                                     class="w-24 h-24 object-cover">
                                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                    <button type="button"
                                                            wire:click="removePhoto({{ $index }})"
                                                            class="w-8 h-8 bg-white/90 rounded-full flex items-center justify-center text-rose-600 hover:bg-white transition-colors">
                                                        <span class="material-symbols-outlined text-[18px]">close</span>
                                                    </button>
                                                </div>
                                                <div class="absolute bottom-1 right-1 bg-black/60 text-white text-[10px] px-1.5 py-0.5 rounded">
                                                    {{ $index + 1 }}/3
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Upload progress --}}
                                <div wire:loading wire:target="photos" class="mt-2">
                                    <div class="flex items-center gap-2 text-sm text-blue-600">
                                        <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Mengunggah foto...
                                    </div>
                                </div>

                                @error('photos')
                                    <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">error</span>
                                        {{ $message }}
                                    </p>
                                @enderror
                                @error('photos.*')
                                    <p class="mt-1.5 text-xs text-rose-600 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">error</span>
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Divider --}}
                            <div class="border-t border-gray-100"></div>

                            {{-- Location Picker Section --}}
                            <div class="space-y-4">
                                <div class="flex items-center gap-2 text-sm font-medium text-gray-700 mb-3">
                                    <span class="material-symbols-outlined text-[18px] text-gray-400">location_on</span>
                                    Lokasi Kejadian
                                    <span class="text-xs text-gray-400 font-normal">(opsional)</span>
                                </div>
                                <p class="text-xs text-gray-400 -mt-2">Klik pada peta untuk menandai lokasi laporan</p>

                                <div id="report-map"
                                     class="w-full h-56 md:h-64 rounded-xl border border-gray-200 bg-gray-50 overflow-hidden"
                                     wire:ignore></div>

                                @if($latitude && $longitude)
                                    <div class="flex items-center gap-3 p-3 bg-blue-50 rounded-xl border border-blue-100">
                                        <span class="material-symbols-outlined text-[20px] text-blue-600">pin_drop</span>
                                        <div class="flex-1">
                                            <p class="text-xs text-blue-700 font-medium">Lokasi dipilih</p>
                                            <p class="text-xs text-blue-600 font-mono">
                                                {{ number_format($latitude, 6) }}, {{ number_format($longitude, 6) }}
                                            </p>
                                        </div>
                                        <button type="button"
                                                wire:click="clearLocation"
                                                class="text-xs text-blue-600 hover:text-blue-800 font-medium transition-colors flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">close</span>
                                            Hapus
                                        </button>
                                    </div>
                                @endif
                            </div>

                            {{-- Submit Button --}}
                            <div class="pt-4 border-t border-gray-100">
                                <button type="submit"
                                        wire:loading.attr="disabled"
                                        wire:target="submit"
                                        class="w-full sm:w-auto px-8 py-3 rounded-xl text-white font-semibold shadow-sm hover:shadow-md hover:scale-[1.02] transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 flex items-center justify-center gap-2"
                                        style="background-color: var(--primary-color);">
                                    <span wire:loading.remove wire:target="submit" class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[20px]">send</span>
                                        Kirim Laporan
                                    </span>
                                    <span wire:loading wire:target="submit" class="flex items-center gap-2">
                                        <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Mengirim...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Right Column: Status Tracking --}}
                <div class="lg:col-span-1 space-y-6">
                    {{-- Track Report Status --}}
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6" x-data="scrollReveal" x-ref="el">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[22px]" style="color: var(--primary-color);">search</span>
                            Lacak Laporan
                        </h2>
                        <p class="text-xs text-gray-400 mb-4">Masukkan kode pelacakan untuk melihat status laporan Anda</p>

                        <div class="flex gap-2">
                            <input type="text"
                                   wire:model="trackingSearch"
                                   placeholder="RPT-XXXXXXXX"
                                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-sm font-mono uppercase">
                            <button wire:click="searchReport"
                                    class="px-4 py-2.5 rounded-xl text-white font-medium text-sm transition-all hover:shadow-md"
                                    style="background-color: var(--primary-color);">
                                <span class="material-symbols-outlined text-[20px]">search</span>
                            </button>
                        </div>

                        {{-- Tracking Result --}}
                        @if($trackedReport)
                            @php
                                $statusColors = [
                                    'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                ];
                                $statusLabels = [
                                    'pending' => 'Menunggu',
                                    'in_progress' => 'Diproses',
                                    'resolved' => 'Selesai',
                                    'rejected' => 'Ditolak',
                                ];
                                $statusIcons = [
                                    'pending' => 'schedule',
                                    'in_progress' => 'autorenew',
                                    'resolved' => 'check_circle',
                                    'rejected' => 'cancel',
                                ];
                                $tColor = $statusColors[$trackedReport->status] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                $tLabel = $statusLabels[$trackedReport->status] ?? $trackedReport->status;
                                $tIcon = $statusIcons[$trackedReport->status] ?? 'info';
                            @endphp
                            <div class="mt-4 p-4 rounded-xl border border-gray-100 bg-gray-50">
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <h3 class="text-sm font-semibold text-gray-800 line-clamp-2">{{ $trackedReport->title }}</h3>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium border shrink-0 {{ $tColor }}">
                                        <span class="material-symbols-outlined text-[14px]">{{ $tIcon }}</span>
                                        {{ $tLabel }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 mb-2">{{ ucfirst($trackedReport->category) }} &middot; {{ $trackedReport->created_at->format('d M Y') }}</p>
                                @if($trackedReport->admin_note)
                                    <div class="mt-2 p-2.5 bg-white rounded-lg border border-gray-100">
                                        <p class="text-xs text-gray-500">
                                            <span class="font-medium text-gray-700">Catatan Admin:</span> {{ $trackedReport->admin_note }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($trackingNotFound)
                            <div class="mt-4 p-4 rounded-xl bg-rose-50 border border-rose-100 text-center">
                                <span class="material-symbols-outlined text-[24px] text-rose-400">search_off</span>
                                <p class="text-sm text-rose-600 mt-1">Laporan tidak ditemukan</p>
                                <p class="text-xs text-rose-400 mt-0.5">Periksa kembali kode pelacakan Anda</p>
                            </div>
                        @endif
                    </div>

                    {{-- My Reports (if authenticated) --}}
                    @if($myReports->count() > 0)
                        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                            <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[22px]" style="color: var(--primary-color);">history</span>
                                Laporan Saya
                            </h2>

                            <div class="space-y-3">
                                @foreach($myReports as $report)
                                    @php
                                        $statusColors = [
                                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        ];
                                        $statusLabels = [
                                            'pending' => 'Menunggu',
                                            'in_progress' => 'Diproses',
                                            'resolved' => 'Selesai',
                                            'rejected' => 'Ditolak',
                                        ];
                                        $sColor = $statusColors[$report->status] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                        $sLabel = $statusLabels[$report->status] ?? $report->status;
                                    @endphp
                                    <div class="p-3 rounded-xl border border-gray-100 hover:border-gray-200 hover:shadow-sm transition-all duration-200">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="text-sm font-medium text-gray-800 line-clamp-1">{{ $report->title }}</h3>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium border shrink-0 {{ $sColor }}">
                                                {{ $sLabel }}
                                            </span>
                                        </div>
                                        <div class="mt-1.5 flex items-center gap-3 text-xs text-gray-400">
                                            <span class="flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[12px]">category</span>
                                                {{ ucfirst($report->category) }}
                                            </span>
                                            <span>&middot;</span>
                                            <span>{{ $report->created_at->diffForHumans() }}</span>
                                        </div>
                                        @if($report->admin_note)
                                            <p class="mt-2 text-xs text-gray-500 italic bg-gray-50 rounded-lg px-2.5 py-1.5 border border-gray-100">
                                                <span class="font-medium not-italic">Admin:</span> {{ $report->admin_note }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Info Card --}}
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-2xl border border-blue-100 p-6">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-blue-600">info</span>
                            Panduan Pelaporan
                        </h3>
                        <ul class="space-y-2.5 text-xs text-gray-600">
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-[14px] text-blue-500 mt-0.5 shrink-0">check_circle</span>
                                Isi judul yang jelas dan deskriptif
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-[14px] text-blue-500 mt-0.5 shrink-0">check_circle</span>
                                Sertakan foto untuk memperjelas laporan
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-[14px] text-blue-500 mt-0.5 shrink-0">check_circle</span>
                                Tandai lokasi pada peta jika memungkinkan
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-[14px] text-blue-500 mt-0.5 shrink-0">check_circle</span>
                                Simpan kode pelacakan setelah mengirim
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('livewire:initialized', function () {
            const mapEl = document.getElementById('report-map');
            if (!mapEl) return;

            let defaultLat = -2.5;
            let defaultLng = 118.0;
            let defaultZoom = 5;

            @php
                $tenant = currentTenant();
                $tLat = $tenant?->latitude;
                $tLng = $tenant?->longitude;
            @endphp

            @if($tLat && $tLng)
                defaultLat = {{ $tLat }};
                defaultLng = {{ $tLng }};
                defaultZoom = 13;
            @endif

            const map = L.map('report-map', {
                scrollWheelZoom: false,
                zoomControl: true,
            }).setView([defaultLat, defaultLng], defaultZoom);

            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a> &copy; <a href="https://carto.com/">CARTO</a>',
                maxZoom: 19,
            }).addTo(map);

            let marker = null;

            @if($latitude && $longitude)
                marker = L.marker([{{ $latitude }}, {{ $longitude }}], {
                    icon: L.divIcon({
                        className: 'custom-marker',
                        html: '<div style="width:24px;height:24px;background:var(--primary-color,#3b82f6);border-radius:50%;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);"></div>',
                        iconSize: [24, 24],
                        iconAnchor: [12, 12],
                    })
                }).addTo(map);
                map.setView([{{ $latitude }}, {{ $longitude }}], 15);
            @endif

            map.on('click', function (e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;

                if (marker) {
                    marker.setLatLng(e.latlng);
                } else {
                    marker = L.marker(e.latlng, {
                        icon: L.divIcon({
                            className: 'custom-marker',
                            html: '<div style="width:24px;height:24px;background:var(--primary-color,#3b82f6);border-radius:50%;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);"></div>',
                            iconSize: [24, 24],
                            iconAnchor: [12, 12],
                        })
                    }).addTo(map);
                }

                @this.call('setLocation', lat, lng);
            });

            Livewire.on('locationCleared', function () {
                if (marker) {
                    map.removeLayer(marker);
                    marker = null;
                }
            });
        });
    </script>
@endpush
