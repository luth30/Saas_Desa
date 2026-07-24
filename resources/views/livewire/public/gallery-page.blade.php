<div>
    {{-- ============================================================
         GALLERY / WISATA PAGE (Task 8.1)
         - Cinematic tourism gallery with masonry/asymmetric grid
         - Tourism cards with overlay text and hover zoom
         - Lightbox integration with keyboard and swipe navigation
         - Category filter pills
         - Empty state when no gallery entries
         Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6
    ============================================================ --}}

    {{-- Page Header --}}
    <section class="pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.public.section-heading', [
                'title' => 'Wisata & Galeri Desa',
                'subtitle' => 'Jelajahi keindahan dan destinasi wisata di desa kami melalui galeri foto yang menakjubkan',
            ])

            {{-- Category Filter Pills --}}
            <div class="flex flex-wrap justify-center gap-2 mt-8">
                <button wire:click="filterCategory('')"
                        class="px-5 py-2.5 min-h-[44px] rounded-full text-sm font-medium transition-all duration-200 {{ $selectedCategory === '' ? 'text-white shadow-lg hover-lift' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 hover:shadow-sm' }}"
                        @if($selectedCategory === '') style="background-color: var(--primary-color);" @endif>
                    Semua
                </button>
                @foreach($categories as $key => $label)
                    <button wire:click="filterCategory('{{ $key }}')"
                            class="px-5 py-2.5 min-h-[44px] rounded-full text-sm font-medium transition-all duration-200 {{ $selectedCategory === $key ? 'text-white shadow-lg hover-lift' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 hover:shadow-sm' }}"
                            @if($selectedCategory === $key) style="background-color: var(--primary-color);" @endif>
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Gallery Content --}}
    <section class="pb-20 lg:pb-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($galleries->isEmpty())
                @include('components.public.empty-state', [
                    'icon' => 'landscape',
                    'title' => 'Belum Ada Foto dalam Galeri',
                    'message' => 'Destinasi wisata dan dokumentasi desa akan ditampilkan di sini setelah data tersedia.',
                ])
            @else
                @php
                    $galleryImages = [];
                    foreach ($galleries as $g) {
                        $galleryImages[] = [
                            'src' => $g->image,
                            'title' => $g->title,
                            'description' => $g->description ?? '',
                        ];
                    }
                @endphp

                <div
                    x-data="lightbox"
                    x-init="setImages({!! htmlspecialchars(json_encode($galleryImages), ENT_QUOTES, 'UTF-8') !!})"
                    x-on:touchstart="handleTouchStart($event)"
                    x-on:touchend="handleTouchEnd($event)"
                >
                    {{-- Masonry / Asymmetric Grid (Requirement 8.5) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 auto-rows-[260px] sm:auto-rows-[300px]">
                        @foreach($galleries as $index => $gallery)
                            @php
                                $spanClass = '';
                                // Create asymmetric layout: first item spans 2 cols + 2 rows,
                                // every 5th item spans 2 cols for visual interest
                                if ($index === 0) {
                                    $spanClass = 'sm:col-span-2 sm:row-span-2';
                                } elseif ($index % 5 === 4) {
                                    $spanClass = 'lg:col-span-2';
                                }
                            @endphp

                            <div class="{{ $spanClass }} scroll-reveal"
                                 style="transition-delay: {{ min($index * 80, 400) }}ms;"
                                 x-on:click="open({{ $index }})">
                                @include('components.public.tourism-card', [
                                    'image' => $gallery->image,
                                    'title' => $gallery->title,
                                    'description' => $gallery->description ?? '',
                                ])
                            </div>
                        @endforeach
                    </div>

                    {{-- Lightbox Overlay (Requirement 8.4) --}}
                    <template x-if="isOpen">
                        <div
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-sm p-4"
                            x-on:click.self="close()"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                        >
                            {{-- Close button --}}
                            <button x-on:click="close()"
                                    class="absolute top-4 right-4 z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors"
                                    aria-label="Tutup">
                                <span class="material-symbols-outlined text-3xl">close</span>
                            </button>

                            {{-- Previous navigation arrow --}}
                            <button x-on:click="prev()"
                                    class="absolute left-4 z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors"
                                    aria-label="Foto sebelumnya">
                                <span class="material-symbols-outlined text-4xl">chevron_left</span>
                            </button>

                            {{-- Next navigation arrow --}}
                            <button x-on:click="next()"
                                    class="absolute right-4 z-50 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white transition-colors"
                                    aria-label="Foto berikutnya">
                                <span class="material-symbols-outlined text-4xl">chevron_right</span>
                            </button>

                            {{-- Image display --}}
                            <div class="max-w-5xl w-full flex flex-col items-center">
                                <img
                                    x-bind:src="currentImage ? currentImage.src : ''"
                                    x-bind:alt="currentImage ? currentImage.title : ''"
                                    class="max-w-full max-h-[75vh] object-contain rounded-lg shadow-2xl"
                                />

                                {{-- Caption --}}
                                <div class="mt-4 text-center max-w-lg">
                                    <p x-text="currentImage ? currentImage.title : ''"
                                       class="text-white text-lg font-semibold font-display"></p>
                                    <p x-show="currentImage && currentImage.description"
                                       x-text="currentImage ? currentImage.description : ''"
                                       class="text-white/70 text-sm mt-1"></p>
                                </div>

                                {{-- Image counter --}}
                                <div class="mt-3 text-white/50 text-sm">
                                    <span x-text="currentIndex + 1"></span> / <span x-text="images.length"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            @endif
        </div>
    </section>
</div>
