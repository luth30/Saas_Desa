<div>
    {{-- ============================================================
         HERO SECTION (Task 5.2)
         - Full viewport height with video/image background
         - Autoplaying muted looping video or image fallback
         - Dark gradient overlay, large Sora heading
         - Primary CTA, scroll-down indicator, floating stat cards
         Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7
    ============================================================ --}}
    <section id="hero" class="relative w-full h-screen min-h-[600px] overflow-hidden flex items-center justify-center">
        {{-- Video / Image / Gradient Background --}}
        @if ($heroVideo)
            <video
                autoplay
                muted
                loop
                playsinline
                class="absolute inset-0 w-full h-full object-cover"
                onerror="this.style.display='none'; this.parentElement.querySelector('.hero-gradient-fallback').style.display='block';"
            >
                <source src="{{ $heroVideo }}" type="video/mp4">
            </video>
            {{-- Gradient fallback (hidden by default, shown on video error) --}}
            <div class="hero-gradient-fallback absolute inset-0 hidden"
                 style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color, #1e293b));"></div>
        @else
            {{-- Image fallback with parallax-like effect --}}
            <div class="absolute inset-0 bg-cover bg-center bg-fixed"
                 style="background-image: url('{{ asset('images/hero-default.jpg') }}'); transform: scale(1.05);">
            </div>
        @endif

        {{-- Dark gradient overlay (bottom-to-transparent) --}}
        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent"></div>

        {{-- Hero Content --}}
        <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-5xl sm:text-6xl lg:text-7xl font-bold text-white leading-tight font-display mb-6 scroll-reveal">
                {{ $heroTitle ?? 'Selamat Datang di ' . $tenantName }}
            </h1>
            <p class="text-lg sm:text-xl text-white/80 max-w-2xl mx-auto mb-10">
                Portal informasi dan layanan desa untuk warga
            </p>

            {{-- Primary CTA smooth-scrolling to next section --}}
            <a href="#statistik"
               class="inline-flex items-center gap-2 px-8 py-4 rounded-xl font-semibold text-white text-lg shadow-2xl hover:shadow-3xl transition-all duration-300 hover:-translate-y-1 hover:scale-105"
               style="background: var(--primary-color); box-shadow: 0 8px 30px -6px color-mix(in srgb, var(--primary-color) 50%, transparent);"
               onclick="event.preventDefault(); document.getElementById('statistik').scrollIntoView({behavior: 'smooth'});">
                <span class="material-symbols-outlined text-[20px]">explore</span>
                Jelajahi Desa
            </a>
        </div>

        {{-- Scroll-down indicator (bouncing chevron) --}}
        <div class="absolute bottom-8 left-1/2 -translate-x-1/2 z-10 animate-bounce">
            <a href="#statistik" onclick="event.preventDefault(); document.getElementById('statistik').scrollIntoView({behavior: 'smooth'});">
                <span class="material-symbols-outlined text-4xl text-white/70 hover:text-white transition-colors">
                    keyboard_arrow_down
                </span>
            </a>
        </div>

        {{-- Floating glassmorphism stat preview cards (2-3 key stats) --}}
        @if (count($stats) >= 2)
            <div class="absolute bottom-16 left-1/2 -translate-x-1/2 z-10 hidden md:flex gap-4">
                @php $previewStats = array_slice($stats, 0, 3); @endphp
                @foreach ($previewStats as $index => $stat)
                    <div class="glass-panel px-6 py-3 rounded-xl flex items-center gap-3 scroll-reveal"
                         style="transition-delay: {{ $index * 150 }}ms;">
                        <span class="material-symbols-outlined text-2xl text-white/90">{{ $stat['icon'] }}</span>
                        <div>
                            <div class="text-white font-bold text-lg">{{ number_format($stat['value']) }}</div>
                            <div class="text-white/70 text-xs">{{ $stat['label'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ============================================================
         STATISTICS SECTION (Task 5.3)
         - Responsive grid with stat-card components
         - Counter animations with IntersectionObserver
         - Hover scale-105 and shadow elevation
         Requirements: 4.1, 4.2, 4.3, 4.4, 4.5
    ============================================================ --}}
    <section id="statistik" class="py-20 lg:py-28 bg-gray-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Statistik Desa',
                'subtitle' => 'Data kependudukan dan informasi desa terkini',
            ])

            @if (count($stats) > 0)
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 md:gap-6">
                    @foreach ($stats as $index => $stat)
                        @include('components.public.stat-card', [
                            'icon' => $stat['icon'],
                            'value' => $stat['value'],
                            'label' => $stat['label'],
                            'delay' => $index * 100,
                        ])
                    @endforeach
                </div>
            @else
                @include('components.public.empty-state', [
                    'icon' => 'bar_chart',
                    'title' => 'Data Statistik Belum Tersedia',
                    'message' => 'Data statistik desa akan ditampilkan di sini setelah diperbarui oleh admin.',
                ])
            @endif
        </div>
    </section>

    {{-- ============================================================
         NEWS PREVIEW SECTION (Task 5.4)
         - 6 most recent articles: first featured, rest in grid
         - news-card components with proper props
         - "Lihat Semua Berita" CTA
         - Empty state when no news
         Requirements: 9.1, 9.2, 9.3, 9.5, 9.6
    ============================================================ --}}
    <section id="berita" class="py-20 lg:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Berita Terbaru',
                'subtitle' => 'Informasi dan kegiatan desa terkini',
            ])

            @if (count($recentNews) > 0)
                {{-- Featured article (first/most recent) --}}
                @php $featured = $recentNews[0]; @endphp
                <div class="mb-8">
                    @include('components.public.news-card', [
                        'title' => $featured['title'],
                        'slug' => $featured['slug'],
                        'image' => $featured['featured_image'] ?? '',
                        'category' => $featured['category'] ?? 'Umum',
                        'date' => $featured['published_at'],
                        'excerpt' => $featured['excerpt'] ?? '',
                        'featured' => true,
                    ])
                </div>

                {{-- Remaining articles in grid --}}
                @if (count($recentNews) > 1)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @php $remaining = array_slice($recentNews, 1); @endphp
                        @foreach ($remaining as $article)
                            @include('components.public.news-card', [
                                'title' => $article['title'],
                                'slug' => $article['slug'],
                                'image' => $article['featured_image'] ?? '',
                                'category' => $article['category'] ?? 'Umum',
                                'date' => $article['published_at'],
                                'excerpt' => $article['excerpt'] ?? '',
                                'featured' => false,
                            ])
                        @endforeach
                    </div>
                @endif

                {{-- CTA --}}
                <div class="mt-12 text-center">
                    @include('components.public.cta-button', [
                        'href' => '/berita',
                        'label' => 'Lihat Semua Berita',
                        'icon' => 'arrow_forward',
                        'variant' => 'primary',
                    ])
                </div>
            @else
                @include('components.public.empty-state', [
                    'icon' => 'article',
                    'title' => 'Belum Ada Berita',
                    'message' => 'Berita dan informasi desa akan ditampilkan di sini.',
                ])
            @endif
        </div>
    </section>

    {{-- ============================================================
         MAP PREVIEW SECTION (Task 5.5)
         - LeafletJS map with tenant coordinates
         - map-controller Alpine component
         - Load markers from API
         - "Lihat Peta Lengkap" CTA
         Requirements: 5.1, 5.2, 5.5
    ============================================================ --}}
    <section id="peta" class="py-20 lg:py-28 bg-gray-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Peta Desa',
                'subtitle' => 'Jelajahi lokasi fasilitas dan tempat menarik di desa',
            ])

            <div class="rounded-2xl overflow-hidden shadow-xl border border-gray-200">
                <div
                    x-data="mapController"
                    x-init="initMap({{ $latitude ?? -1.5 }}, {{ $longitude ?? 116.0 }}, 13)"
                    class="w-full h-[400px] md:h-[500px] relative"
                >
                    <div x-ref="mapContainer" class="w-full h-full z-0"></div>

                    {{-- Map error overlay --}}
                    <div x-show="error" x-cloak class="absolute inset-0 flex items-center justify-center bg-gray-100/90 z-10">
                        @include('components.public.empty-state', [
                            'icon' => 'map',
                            'title' => 'Peta Tidak Dapat Dimuat',
                            'message' => 'Terjadi kesalahan saat memuat peta. Silakan coba lagi.',
                        ])
                    </div>
                </div>
            </div>

            {{-- CTA --}}
            <div class="mt-10 text-center">
                @include('components.public.cta-button', [
                    'href' => '/peta',
                    'label' => 'Lihat Peta Lengkap',
                    'icon' => 'map',
                    'variant' => 'secondary',
                ])
            </div>
        </div>
    </section>

    {{-- ============================================================
         BUDGET PREVIEW SECTION (Task 5.6)
         - Summary card with total budget, spent, remaining, completion
         - Animated counters for budget figures
         - Progress bar for overall completion
         - "Lihat Detail APBDes" CTA
         - Empty state when no budget data
         Requirements: 6.1, 6.4, 6.5, 6.6
    ============================================================ --}}
    <section id="apbdes" class="py-20 lg:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Transparansi Anggaran',
                'subtitle' => 'Informasi penggunaan Anggaran Pendapatan dan Belanja Desa',
            ])

            @if (!empty($budgetSummary) && isset($budgetSummary['total_budget']))
                @php
                    $totalBudget = $budgetSummary['total_budget'] ?? 0;
                    $totalSpent = $budgetSummary['total_spent'] ?? 0;
                    $totalRemaining = $totalBudget - $totalSpent;
                    $completion = $budgetSummary['completion'] ?? 0;
                    $clampedCompletion = max(0, min(100, (float) $completion));
                @endphp

                <div class="max-w-4xl mx-auto">
                    {{-- Summary Card --}}
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-lg p-6 md:p-8">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                            {{-- Total Budget --}}
                            <div class="text-center p-4 rounded-xl bg-emerald-50">
                                <p class="text-sm text-emerald-700 font-medium mb-1">Total Anggaran</p>
                                <div x-data="counter" data-target="{{ $totalBudget }}" data-prefix="Rp ">
                                    <span x-text="display" class="text-2xl md:text-3xl font-bold text-emerald-800 font-display">0</span>
                                </div>
                            </div>

                            {{-- Total Spent --}}
                            <div class="text-center p-4 rounded-xl bg-blue-50">
                                <p class="text-sm text-blue-700 font-medium mb-1">Realisasi</p>
                                <div x-data="counter" data-target="{{ $totalSpent }}" data-prefix="Rp ">
                                    <span x-text="display" class="text-2xl md:text-3xl font-bold text-blue-800 font-display">0</span>
                                </div>
                            </div>

                            {{-- Remaining --}}
                            <div class="text-center p-4 rounded-xl bg-amber-50">
                                <p class="text-sm text-amber-700 font-medium mb-1">Sisa Anggaran</p>
                                <div x-data="counter" data-target="{{ $totalRemaining }}" data-prefix="Rp ">
                                    <span x-text="display" class="text-2xl md:text-3xl font-bold text-amber-800 font-display">0</span>
                                </div>
                            </div>
                        </div>

                        {{-- Overall Progress Bar --}}
                        <div class="mt-4">
                            @include('components.public.progress-bar', [
                                'percentage' => $clampedCompletion,
                                'label' => 'Realisasi Anggaran',
                                'color' => $clampedCompletion >= 80 ? 'green' : ($clampedCompletion >= 50 ? 'yellow' : 'red'),
                            ])
                        </div>
                    </div>

                    {{-- CTA --}}
                    <div class="mt-10 text-center">
                        @include('components.public.cta-button', [
                            'href' => '/apbdes',
                            'label' => 'Lihat Detail APBDes',
                            'icon' => 'account_balance',
                            'variant' => 'primary',
                        ])
                    </div>
                </div>
            @else
                @include('components.public.empty-state', [
                    'icon' => 'account_balance',
                    'title' => 'Data Anggaran Belum Tersedia',
                    'message' => 'Informasi APBDes akan ditampilkan setelah data anggaran dipublikasikan.',
                ])
            @endif
        </div>
    </section>

    {{-- ============================================================
         UMKM PREVIEW SECTION (Task 5.7)
         - Highlighted UMKM entries as modern cards
         - Category badges and WhatsApp CTA
         - "Lihat Semua UMKM" CTA
         - Empty state when no UMKM data
         Requirements: 7.1, 7.3, 7.4, 7.7
    ============================================================ --}}
    <section id="umkm" class="py-20 lg:py-28 bg-gray-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'UMKM Desa',
                'subtitle' => 'Dukung usaha lokal dan temukan produk unggulan desa',
            ])

            @if (count($umkmHighlights) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($umkmHighlights as $umkm)
                        @include('components.public.umkm-card', [
                            'name' => $umkm['name'],
                            'owner' => $umkm['category'],
                            'category' => $umkm['category'],
                            'logo' => $umkm['logo'] ?? null,
                            'description' => ($umkm['product_count'] ?? 0) . ' produk tersedia',
                            'phone' => '',
                        ])
                    @endforeach
                </div>

                {{-- CTA --}}
                <div class="mt-12 text-center">
                    @include('components.public.cta-button', [
                        'href' => '/umkm',
                        'label' => 'Lihat Semua UMKM',
                        'icon' => 'storefront',
                        'variant' => 'primary',
                    ])
                </div>
            @else
                @include('components.public.empty-state', [
                    'icon' => 'storefront',
                    'title' => 'Belum Ada UMKM Terdaftar',
                    'message' => 'Informasi UMKM desa akan ditampilkan di sini setelah data tersedia.',
                ])
            @endif
        </div>
    </section>

    {{-- ============================================================
         TOURISM / WISATA SECTION (Task 5.8)
         - Cinematic tourism cards with overlay text and hover zoom
         - Masonry/asymmetric grid layout
         - Lightbox integration via Alpine.js
         - Empty state when no tourism data
         Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6
    ============================================================ --}}
    <section id="wisata" class="py-20 lg:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Wisata Desa',
                'subtitle' => 'Jelajahi keindahan dan destinasi wisata di desa kami',
            ])

            @if (count($tourismSpots) > 0)
                <div
                    x-data="lightbox"
                    x-on:keydown.escape.window="close()"
                    x-on:keydown.arrow-left.window="prev()"
                    x-on:keydown.arrow-right.window="next()"
                >
                    {{-- Asymmetric masonry grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 auto-rows-[280px] sm:auto-rows-[320px]">
                        @foreach ($tourismSpots as $index => $spot)
                            @php
                                $spanClass = '';
                                if ($index === 0) {
                                    $spanClass = 'sm:col-span-2 sm:row-span-2 sm:auto-rows-auto';
                                } elseif ($index === 3) {
                                    $spanClass = 'lg:col-span-2';
                                }
                            @endphp
                            <div class="{{ $spanClass }}"
                                 x-on:click="open({{ $index }}, {!! htmlspecialchars(json_encode(array_map(function($s) { return ['src' => $s['image'], 'title' => $s['title']]; }, $tourismSpots)), ENT_QUOTES, 'UTF-8') !!})">
                                @include('components.public.tourism-card', [
                                    'image' => $spot['image'],
                                    'title' => $spot['title'],
                                    'description' => $spot['description'] ?? '',
                                ])
                            </div>
                        @endforeach
                    </div>

                    {{-- Lightbox overlay --}}
                    <template x-if="isOpen">
                        <div
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
                            x-on:click.self="close()"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                        >
                            {{-- Close button --}}
                            <button x-on:click="close()" class="absolute top-4 right-4 text-white/80 hover:text-white z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-colors">
                                <span class="material-symbols-outlined text-3xl">close</span>
                            </button>

                            {{-- Navigation arrows --}}
                            <button x-on:click="prev()" class="absolute left-4 text-white/80 hover:text-white z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-colors">
                                <span class="material-symbols-outlined text-4xl">chevron_left</span>
                            </button>
                            <button x-on:click="next()" class="absolute right-4 text-white/80 hover:text-white z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-colors">
                                <span class="material-symbols-outlined text-4xl">chevron_right</span>
                            </button>

                            {{-- Image --}}
                            <img
                                x-bind:src="currentImage"
                                x-bind:alt="currentTitle"
                                class="max-w-full max-h-[85vh] object-contain rounded-lg"
                            />

                            {{-- Caption --}}
                            <div class="absolute bottom-6 left-1/2 -translate-x-1/2 text-center">
                                <p x-text="currentTitle" class="text-white text-lg font-semibold font-display"></p>
                            </div>
                        </div>
                    </template>
                </div>
            @else
                @include('components.public.empty-state', [
                    'icon' => 'landscape',
                    'title' => 'Belum Ada Data Wisata',
                    'message' => 'Destinasi wisata desa akan ditampilkan di sini setelah data tersedia.',
                ])
            @endif
        </div>
    </section>
</div>
