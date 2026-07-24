<div>
    {{-- Page Header --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-white border-b border-gray-100">
        <div class="absolute inset-0 opacity-5">
            <div class="absolute top-0 right-0 w-96 h-96 rounded-full bg-gradient-to-br from-emerald-400 to-teal-500 blur-3xl -translate-y-1/2 translate-x-1/3"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20">
            @include('components.public.section-heading', [
                'title' => 'Berita Desa',
                'subtitle' => 'Informasi terbaru seputar kegiatan dan perkembangan desa',
                'align' => 'left',
            ])
        </div>
    </section>

    {{-- News Content --}}
    <section class="py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($news && $news->count() > 0)
                @php
                    $featured = $news->first();
                    $remaining = $news->slice(1);
                @endphp

                {{-- Featured Article (Most Recent) - Requirement 9.2 --}}
                <div class="mb-12">
                    @include('components.public.news-card', [
                        'title' => $featured->title,
                        'slug' => $featured->slug,
                        'image' => $featured->featured_image ?? '',
                        'category' => $featured->category ?? 'Umum',
                        'date' => $featured->published_at,
                        'excerpt' => $featured->excerpt ?? '',
                        'featured' => true,
                    ])
                </div>

                {{-- Remaining Articles Grid - Requirement 9.3 --}}
                @if($remaining->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                        @foreach($remaining as $article)
                            @include('components.public.news-card', [
                                'title' => $article->title,
                                'slug' => $article->slug,
                                'image' => $article->featured_image ?? '',
                                'category' => $article->category ?? 'Umum',
                                'date' => $article->published_at,
                                'excerpt' => $article->excerpt ?? '',
                                'featured' => false,
                            ])
                        @endforeach
                    </div>
                @endif

                {{-- Pagination - Requirement 9.4 --}}
                <div class="mt-12">
                    {{ $news->links() }}
                </div>
            @else
                {{-- Empty State - Requirement 9.6 --}}
                @include('components.public.empty-state', [
                    'icon' => 'newspaper',
                    'title' => 'Belum Ada Berita',
                    'message' => 'Berita dan informasi terbaru seputar desa akan ditampilkan di sini.',
                ])
            @endif
        </div>
    </section>
</div>
