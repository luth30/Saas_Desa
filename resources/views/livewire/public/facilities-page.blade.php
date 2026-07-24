<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        {{-- Page Header --}}
        <div class="text-center mb-10">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-3">Fasilitas Desa</h1>
            <p class="text-gray-600 max-w-xl mx-auto">Informasi fasilitas umum yang tersedia di desa</p>
        </div>

        {{-- Controls: Type Filter + View Toggle --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-8">
            {{-- Type Filter --}}
            <div class="flex flex-wrap justify-center gap-2">
                <button wire:click="filterType('')"
                        class="px-4 py-2.5 min-h-[44px] rounded-full text-sm font-medium transition-all {{ $selectedType === '' ? 'text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                        @if($selectedType === '') style="background-color: var(--primary-color);" @endif>
                    Semua
                </button>
                @foreach($types as $key => $label)
                    <button wire:click="filterType('{{ $key }}')"
                            class="px-4 py-2.5 min-h-[44px] rounded-full text-sm font-medium transition-all {{ $selectedType === $key ? 'text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                            @if($selectedType === $key) style="background-color: var(--primary-color);" @endif>
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- View Mode Toggle --}}
            <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                <button wire:click="setViewMode('list')"
                        class="flex items-center gap-1 px-3 py-1.5 rounded-md text-sm font-medium transition-all {{ $viewMode === 'list' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700' }}">
                    <span class="material-symbols-outlined text-[18px]">list</span>
                    List
                </button>
                <button wire:click="setViewMode('map')"
                        class="flex items-center gap-1 px-3 py-1.5 rounded-md text-sm font-medium transition-all {{ $viewMode === 'map' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700' }}">
                    <span class="material-symbols-outlined text-[18px]">map</span>
                    Peta
                </button>
            </div>
        </div>

        {{-- Content --}}
        @if($facilities->isEmpty())
            <div class="text-center py-16">
                <span class="material-symbols-outlined text-[64px] text-gray-300 mb-4">location_city</span>
                <p class="text-gray-500 text-lg">Belum ada data fasilitas</p>
            </div>
        @else
            {{-- List View --}}
            @if($viewMode === 'list')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($facilities as $facility)
                        <div class="bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-300 overflow-hidden">
                            @if($facility->image)
                                <div class="h-40 overflow-hidden">
                                    <img src="{{ $facility->image }}"
                                         alt="{{ $facility->name }}"
                                         class="w-full h-full object-cover"
                                         loading="lazy"
                                         sizes="(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw">
                                </div>
                            @else
                                <div class="h-40 flex items-center justify-center bg-gray-50">
                                    <span class="material-symbols-outlined text-[48px] text-gray-300">location_city</span>
                                </div>
                            @endif

                            <div class="p-5">
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <h3 class="font-semibold text-gray-900 text-lg leading-tight">{{ $facility->name }}</h3>
                                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                        {{ $types[$facility->type] ?? $facility->type }}
                                    </span>
                                </div>

                                @if($facility->description)
                                    <p class="text-gray-600 text-sm mb-3 line-clamp-2">{{ $facility->description }}</p>
                                @endif

                                @if($facility->address)
                                    <div class="flex items-start gap-1.5 text-sm text-gray-500 mb-2">
                                        <span class="material-symbols-outlined text-[16px] mt-0.5 shrink-0">location_on</span>
                                        <span>{{ $facility->address }}</span>
                                    </div>
                                @endif

                                @if($facility->phone)
                                    <div class="flex items-center gap-1.5 text-sm text-gray-500 mb-2">
                                        <span class="material-symbols-outlined text-[16px] shrink-0">phone</span>
                                        <span>{{ $facility->phone }}</span>
                                    </div>
                                @endif

                                @if($facility->operating_hours)
                                    <div class="flex items-start gap-1.5 text-sm text-gray-500">
                                        <span class="material-symbols-outlined text-[16px] mt-0.5 shrink-0">schedule</span>
                                        <span>
                                            @php
                                                $hours = $facility->operating_hours;
                                                $display = is_array($hours) && isset($hours['open'], $hours['close'])
                                                    ? $hours['open'] . ' - ' . $hours['close']
                                                    : (is_string($hours) ? $hours : json_encode($hours));
                                            @endphp
                                            {{ $display }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Map View --}}
            @if($viewMode === 'map')
                @php
                    $facilitiesWithCoords = $facilities->filter(function ($f) {
                        return $f->latitude && $f->longitude;
                    });
                    $mapData = $facilitiesWithCoords->map(function ($f) use ($types) {
                        return [
                            'id' => $f->id,
                            'name' => $f->name,
                            'description' => $f->description ?? '',
                            'type' => $types[$f->type] ?? $f->type,
                            'address' => $f->address ?? '',
                            'lat' => (float) $f->latitude,
                            'lng' => (float) $f->longitude,
                        ];
                    })->values()->toArray();
                @endphp

                <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm">
                    <div id="facilities-map" class="w-full h-[500px]" wire:ignore></div>
                </div>

                {{-- Facility list below map --}}
                @if($facilitiesWithCoords->isNotEmpty())
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($facilitiesWithCoords as $facility)
                            <div class="flex items-start gap-3 p-4 bg-white rounded-lg border border-gray-100 shadow-sm">
                                <span class="material-symbols-outlined text-[24px] mt-0.5 shrink-0" style="color: var(--primary-color);">location_on</span>
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ $facility->name }}</h4>
                                    <p class="text-sm text-gray-500">{{ $types[$facility->type] ?? $facility->type }}</p>
                                    @if($facility->address)
                                        <p class="text-sm text-gray-400 mt-0.5">{{ $facility->address }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif
    </div>

    @if($viewMode === 'map' && !$facilities->isEmpty())
        @push('head')
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        @endpush

        @push('scripts')
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    initFacilitiesMap();
                });

                document.addEventListener('livewire:navigated', function () {
                    initFacilitiesMap();
                });

                function initFacilitiesMap() {
                    var mapEl = document.getElementById('facilities-map');
                    if (!mapEl || mapEl._leaflet_id) return;

                    var facilities = {!! json_encode($mapData) !!};

                    if (facilities.length === 0) return;

                    var map = L.map('facilities-map').setView([facilities[0].lat, facilities[0].lng], 14);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19
                    }).addTo(map);

                    var bounds = [];

                    facilities.forEach(function (f) {
                        var marker = L.marker([f.lat, f.lng]).addTo(map);
                        var popupContent = '<div class="text-sm">' +
                            '<strong>' + f.name + '</strong><br>' +
                            '<span class="text-gray-500">' + f.type + '</span>';
                        if (f.address) {
                            popupContent += '<br><span class="text-gray-400">' + f.address + '</span>';
                        }
                        popupContent += '</div>';
                        marker.bindPopup(popupContent);
                        bounds.push([f.lat, f.lng]);
                    });

                    if (bounds.length > 1) {
                        map.fitBounds(bounds, { padding: [30, 30] });
                    }
                }
            </script>
        @endpush
    @endif
</div>
