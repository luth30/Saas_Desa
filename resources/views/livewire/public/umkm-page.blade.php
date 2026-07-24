{{--
  UMKM Marketplace Page (Redesigned)

  Displays active UMKM businesses with category filtering, modern cards,
  WhatsApp CTA, product sub-grids, hover animations, and pagination.

  Data from UmkmPage component:
    - $umkms      (LengthAwarePaginator|null) Paginated UMKM entries with products
    - $categories (array)                     Available category strings
    - $category   (string)                    Currently selected filter ('' = all)

  Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7
--}}
<div class="min-h-screen bg-gradient-to-b from-gray-50 to-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">

        {{-- Page Header --}}
        @include('components.public.section-heading', [
            'title' => 'UMKM Marketplace',
            'subtitle' => 'Temukan dan dukung usaha mikro, kecil, dan menengah dari desa kami',
        ])

        {{-- Category Filter Pills (horizontal scrollable) --}}
        <div class="mb-10 overflow-x-auto scrollbar-hide -mx-4 px-4 sm:mx-0 sm:px-0">
            <div class="flex items-center gap-2 min-w-max sm:flex-wrap sm:justify-center sm:min-w-0">
                {{-- "Semua" pill --}}
                @include('components.public.category-pill', [
                    'label' => 'Semua',
                    'value' => '',
                    'active' => $category === '',
                ])

                @foreach($categories as $cat)
                    @include('components.public.category-pill', [
                        'label' => ucfirst($cat),
                        'value' => $cat,
                        'active' => $category === $cat,
                    ])
                @endforeach
            </div>
        </div>

        {{-- UMKM Grid --}}
        @if($umkms && $umkms->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                @foreach($umkms as $umkm)
                    <div class="scroll-reveal group" style="animation-delay: {{ $loop->index * 50 }}ms;">
                        {{-- UMKM Card --}}
                        @include('components.public.umkm-card', [
                            'name' => $umkm->name,
                            'owner' => $umkm->owner_name,
                            'category' => $umkm->category,
                            'logo' => $umkm->logo,
                            'description' => $umkm->description ?? '',
                            'phone' => $umkm->phone ?? '',
                        ])

                        {{-- Product Sub-grid (expandable) --}}
                        @if($umkm->products && $umkm->products->count() > 0)
                            <div x-data="{ expanded: false }" class="mt-3">
                                <button
                                    @click="expanded = !expanded"
                                    class="w-full flex items-center justify-between px-4 py-2.5 bg-gray-50 hover:bg-gray-100 rounded-xl text-sm font-medium text-gray-600 transition-colors duration-200"
                                >
                                    <span class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                                        {{ $umkm->products->count() }} Produk
                                    </span>
                                    <span
                                        class="material-symbols-outlined text-[18px] transition-transform duration-200"
                                        :class="expanded ? 'rotate-180' : ''"
                                    >expand_more</span>
                                </button>

                                <div
                                    x-show="expanded"
                                    x-collapse
                                    class="mt-2 grid grid-cols-2 gap-2"
                                >
                                    @foreach($umkm->products->take(6) as $product)
                                        <div class="bg-white rounded-xl border border-gray-100 p-3 hover:shadow-sm transition-shadow duration-200">
                                            @if($product->image)
                                                <div class="aspect-square rounded-lg overflow-hidden mb-2 bg-gray-100">
                                                    <img
                                                        src="{{ $product->image }}"
                                                        alt="{{ $product->name }}"
                                                        class="w-full h-full object-cover"
                                                        loading="lazy"
                                                        sizes="(max-width: 768px) 40vw, (max-width: 1024px) 20vw, 15vw"
                                                    />
                                                </div>
                                            @else
                                                <div class="aspect-square rounded-lg mb-2 bg-gray-50 flex items-center justify-center">
                                                    <span class="material-symbols-outlined text-[32px] text-gray-300">inventory_2</span>
                                                </div>
                                            @endif
                                            <p class="text-xs font-medium text-gray-800 line-clamp-2 mb-1">{{ $product->name }}</p>
                                            <p class="text-xs font-bold" style="color: var(--primary-color);">
                                                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="mt-12">
                {{ $umkms->links() }}
            </div>
        @else
            {{-- Empty State --}}
            @include('components.public.empty-state', [
                'icon' => 'storefront',
                'title' => 'Belum Ada UMKM',
                'message' => $category !== ''
                    ? 'Tidak ada UMKM untuk kategori "' . ucfirst($category) . '". Coba pilih kategori lain.'
                    : 'UMKM desa akan ditampilkan di sini setelah terdaftar.',
            ])
        @endif
    </div>
</div>
