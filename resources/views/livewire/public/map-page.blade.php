<div>
    @php
        $categories = [
            'rt_rw' => ['label' => 'RT/RW', 'icon' => 'groups', 'color' => '#6366f1'],
            'sekolah' => ['label' => 'Sekolah', 'icon' => 'school', 'color' => '#f59e0b'],
            'fasilitas' => ['label' => 'Fasilitas', 'icon' => 'apartment', 'color' => '#3b82f6'],
            'wisata' => ['label' => 'Wisata', 'icon' => 'park', 'color' => '#10b981'],
            'umkm' => ['label' => 'UMKM', 'icon' => 'storefront', 'color' => '#ec4899'],
            'laporan' => ['label' => 'Laporan', 'icon' => 'report', 'color' => '#ef4444'],
        ];

        $tenant = currentTenant();
        $latitude = $tenant?->latitude ?? -1.5;
        $longitude = $tenant?->longitude ?? 117.0;
    @endphp

    {{-- Full-width map page with floating panels --}}
    <div class="relative w-full" style="height: calc(100vh - 80px); min-height: 500px;"
         x-data="mapController"
         data-lat="{{ $latitude }}"
         data-lng="{{ $longitude }}"
         data-zoom="13">

        {{-- Map Container --}}
        <div x-ref="mapContainer" class="absolute inset-0 w-full h-full z-0"></div>

        {{-- Floating Glassmorphism Filter Panel --}}
        <div class="absolute top-4 left-4 right-4 sm:left-6 sm:right-auto sm:max-w-lg z-10">
            <div class="glass-panel rounded-2xl p-4 shadow-lg border border-white/20"
                 style="backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); background: rgba(255, 255, 255, 0.88);">
                {{-- Page Title --}}
                <div class="mb-3">
                    <h1 class="text-lg font-bold text-gray-900 font-display">Peta Desa</h1>
                    <p class="text-sm text-gray-600">Temukan lokasi fasilitas, UMKM, dan informasi penting</p>
                </div>

                {{-- Category Filter Pills --}}
                <div class="flex flex-wrap gap-2">
                    {{-- "Semua" pill --}}
                    <button
                        wire:click="$set('selectedCategory', '')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-sm font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $selectedCategory === '' ? 'text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                        @if($selectedCategory === '') style="background-color: var(--primary-color, #6366f1); --tw-ring-color: var(--primary-color, #6366f1);" @endif
                        @if($selectedCategory !== '') style="--tw-ring-color: var(--primary-color, #6366f1);" @endif
                        aria-pressed="{{ $selectedCategory === '' ? 'true' : 'false' }}"
                        role="button"
                    >
                        <span class="material-symbols-outlined text-[16px]">layers</span>
                        Semua
                    </button>

                    {{-- Category pills wired to selectedCategory --}}
                    @foreach($categories as $key => $cat)
                        <button
                            wire:click="$set('selectedCategory', '{{ $key }}')"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-sm font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $selectedCategory === $key ? 'text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                            @if($selectedCategory === $key) style="background-color: {{ $cat['color'] }}; --tw-ring-color: {{ $cat['color'] }};" @endif
                            @if($selectedCategory !== $key) style="--tw-ring-color: {{ $cat['color'] }};" @endif
                            aria-pressed="{{ $selectedCategory === $key ? 'true' : 'false' }}"
                            role="button"
                        >
                            <span class="material-symbols-outlined text-[16px]">{{ $cat['icon'] }}</span>
                            {{ $cat['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Floating Legend Panel (bottom-left) --}}
        <div class="absolute bottom-6 left-4 sm:left-6 z-10">
            <div class="glass-panel rounded-xl p-3 shadow-lg border border-white/20"
                 style="backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); background: rgba(255, 255, 255, 0.88);">
                <h3 class="text-xs font-semibold text-gray-700 mb-2 uppercase tracking-wide">Legenda</h3>
                <div class="flex flex-col gap-1.5">
                    @foreach($categories as $key => $cat)
                        <div class="inline-flex items-center gap-2 text-xs text-gray-600 {{ $selectedCategory !== '' && $selectedCategory !== $key ? 'opacity-40' : '' }} transition-opacity duration-200">
                            <span class="flex items-center justify-center w-5 h-5 rounded-md flex-shrink-0"
                                  style="background-color: {{ $cat['color'] }};">
                                <span class="material-symbols-outlined text-white text-[12px]">{{ $cat['icon'] }}</span>
                            </span>
                            <span class="font-medium">{{ $cat['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Loading Overlay --}}
        <div x-show="loading"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute top-4 right-4 z-10"
             style="display: none;">
            <div class="glass-panel rounded-xl px-4 py-2 shadow-lg border border-white/20 flex items-center gap-2"
                 style="backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); background: rgba(255, 255, 255, 0.88);">
                <svg class="animate-spin h-4 w-4 text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-sm text-gray-600 font-medium">Memuat marker...</span>
            </div>
        </div>

        {{-- Error Overlay with Retry --}}
        <div x-show="error && !loading"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute inset-0 z-20 flex items-center justify-center"
             style="display: none;">
            <div class="absolute inset-0 bg-gray-900/30 backdrop-blur-sm"></div>
            <div class="relative glass-panel rounded-2xl p-8 shadow-xl border border-white/20 max-w-sm mx-4 text-center"
                 style="backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); background: rgba(255, 255, 255, 0.92);">
                <div class="flex items-center justify-center w-16 h-16 rounded-full bg-red-50 mx-auto mb-4">
                    <span class="material-symbols-outlined text-3xl text-red-400">cloud_off</span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 font-display mb-2">Peta Gagal Dimuat</h3>
                <p class="text-sm text-gray-600 mb-6">Terjadi kesalahan saat memuat peta. Periksa koneksi internet Anda dan coba lagi.</p>
                <button
                    x-on:click="retry()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white shadow-md transition-all duration-200 hover:shadow-lg hover:scale-105 focus:outline-none focus:ring-2 focus:ring-offset-2"
                    style="background-color: var(--primary-color, #6366f1); --tw-ring-color: var(--primary-color, #6366f1);"
                >
                    <span class="material-symbols-outlined text-lg">refresh</span>
                    Coba Lagi
                </button>
            </div>
        </div>

        {{-- Empty State Overlay (no markers) --}}
        <div x-show="!loading && !error && markers.length === 0"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute bottom-6 right-4 sm:right-6 z-10"
             style="display: none;">
            <div class="glass-panel rounded-2xl p-6 shadow-lg border border-white/20 max-w-xs text-center"
                 style="backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); background: rgba(255, 255, 255, 0.92);">
                <div class="flex items-center justify-center w-12 h-12 rounded-full bg-gray-100 mx-auto mb-3">
                    <span class="material-symbols-outlined text-2xl text-gray-400">location_off</span>
                </div>
                <h3 class="text-sm font-semibold text-gray-700 font-display mb-1">Belum Ada Marker</h3>
                <p class="text-xs text-gray-500 leading-relaxed">Belum ada lokasi yang ditandai pada peta untuk kategori ini.</p>
            </div>
        </div>

    </div>
</div>

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin="" />
<style>
    /* Modern popup styling for map markers */
    .map-popup-modern .leaflet-popup-content-wrapper {
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
        padding: 0;
        overflow: hidden;
    }
    .map-popup-modern .leaflet-popup-content {
        margin: 0;
        line-height: 1.5;
    }
    .map-popup-modern .leaflet-popup-tip {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    .map-popup-modern .leaflet-popup-close-button {
        top: 8px;
        right: 8px;
        width: 24px;
        height: 24px;
        font-size: 18px;
        color: #6b7280;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .map-popup-modern .leaflet-popup-close-button:hover {
        color: #111827;
    }

    /* Custom marker hover effect */
    .custom-marker:hover > div {
        transform: scale(1.15);
    }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>
@endpush
