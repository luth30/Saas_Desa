<div>
    {{-- Featured Image Header --}}
    @if($article['featured_image'])
        <section class="relative w-full h-[50vh] md:h-[60vh] overflow-hidden bg-gray-900">
            <img src="{{ $article['featured_image'] }}"
                 alt="{{ $article['title'] }}"
                 loading="eager"
                 sizes="100vw"
                 class="w-full h-full object-cover opacity-90">
            <div class="absolute inset-0 bg-gradient-to-t from-gray-900/80 via-gray-900/30 to-transparent"></div>

            {{-- Back Navigation (over image) --}}
            <div class="absolute top-6 left-0 right-0">
                <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                    <a href="/berita"
                       class="inline-flex items-center gap-2 text-sm font-medium text-white/90 hover:text-white transition-colors backdrop-blur-sm bg-white/10 rounded-full px-4 py-2.5 min-h-[44px]">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                        Kembali ke Berita
                    </a>
                </div>
            </div>

            {{-- Article Meta over image --}}
            <div class="absolute bottom-0 left-0 right-0 pb-10">
                <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white backdrop-blur-sm border border-white/20">
                            {{ ucfirst($article['category']) }}
                        </span>
                    </div>
                    <h1 class="text-3xl md:text-4xl lg:text-5xl font-bold text-white leading-tight max-w-3xl" style="font-family: 'Sora', sans-serif;">
                        {{ $article['title'] }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-4 mt-4 text-sm text-white/80">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px]">person</span>
                            {{ $article['author_name'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                            {{ $article['published_at'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                            {{ number_format($article['views_count']) }} kali dilihat
                        </span>
                    </div>
                </div>
            </div>
        </section>
    @else
        {{-- Header without featured image --}}
        <section class="bg-gray-50 border-b border-gray-100">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                <a href="/berita"
                   class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors mb-6 min-h-[44px] py-2">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    Kembali ke Berita
                </a>

                <div class="flex items-center gap-3 mb-4">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                          style="background-color: color-mix(in srgb, var(--primary-color) 10%, transparent); color: var(--primary-color);">
                        {{ ucfirst($article['category']) }}
                    </span>
                </div>
                <h1 class="text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 leading-tight" style="font-family: 'Sora', sans-serif;">
                    {{ $article['title'] }}
                </h1>
                <div class="flex flex-wrap items-center gap-4 mt-4 text-sm text-gray-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">person</span>
                        {{ $article['author_name'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                        {{ $article['published_at'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                        {{ number_format($article['views_count']) }} kali dilihat
                    </span>
                </div>
            </div>
        </section>
    @endif

    {{-- Article Content --}}
    <article class="py-12 md:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Article Body with Prose Styling --}}
            <div class="prose prose-lg md:prose-xl max-w-none
                        prose-headings:font-bold prose-headings:text-gray-900
                        prose-h2:text-2xl prose-h2:mt-10 prose-h2:mb-4
                        prose-h3:text-xl prose-h3:mt-8 prose-h3:mb-3
                        prose-p:text-gray-700 prose-p:leading-relaxed
                        prose-a:font-medium prose-a:no-underline hover:prose-a:underline
                        prose-img:rounded-2xl prose-img:shadow-sm
                        prose-blockquote:border-l-4 prose-blockquote:italic prose-blockquote:text-gray-600
                        prose-strong:text-gray-900
                        prose-ul:text-gray-700 prose-ol:text-gray-700
                        prose-li:marker:text-gray-400"
                 style="--tw-prose-links: var(--primary-color); --tw-prose-quote-borders: var(--primary-color);">
                {!! $article['content'] !!}
            </div>

            {{-- Bottom Navigation --}}
            <div class="mt-14 pt-8 border-t border-gray-100">
                <div class="flex items-center justify-between">
                    <a href="/berita"
                       class="inline-flex items-center gap-2 text-sm font-semibold transition-colors hover:opacity-80 min-h-[44px] py-2"
                       style="color: var(--primary-color);">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                        Kembali ke Daftar Berita
                    </a>

                    {{-- Share hint --}}
                    <div class="flex items-center gap-2 text-sm text-gray-400">
                        <span class="material-symbols-outlined text-[18px]">share</span>
                        <span class="hidden sm:inline">Bagikan artikel ini</span>
                    </div>
                </div>
            </div>
        </div>
    </article>
</div>
