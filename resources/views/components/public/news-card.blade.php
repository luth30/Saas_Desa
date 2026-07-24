{{--
  News Card Component

  Renders a news article card with image, category badge, title, excerpt, and date.
  Supports a featured variant with larger image and more prominent title.
  Links to /berita/{slug} for the full article.

  Props:
    - $title    (string, required)  Article title
    - $slug     (string, required)  URL slug for the article link
    - $image    (string, required)  Featured image URL
    - $category (string, required)  Category name for the badge
    - $date     (string, required)  Publication date (parseable by Carbon)
    - $excerpt  (string, required)  Short excerpt/summary
    - $featured (bool, default false)  Whether to render the larger featured variant

  Usage (via @include in Livewire views):
    @include('components.public.news-card', [
        'title' => $article['title'],
        'slug' => $article['slug'],
        'image' => $article['featured_image'],
        'category' => $article['category'],
        'date' => $article['published_at'],
        'excerpt' => $article['excerpt'],
        'featured' => true,
    ])

  Requirements: 9.2, 9.3, 14.1, 14.2
--}}
@props([
    'title',
    'slug',
    'image',
    'category',
    'date',
    'excerpt',
    'featured' => false,
])

@php
    $formattedDate = \Carbon\Carbon::parse($date)->translatedFormat('d M Y');
@endphp

@if ($featured)
{{-- Featured variant: larger image area, prominent title (Requirement 9.2) --}}
<a href="/berita/{{ $slug }}" class="group block hover-lift rounded-2xl overflow-hidden bg-white border border-gray-100 shadow-sm">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-0">
        {{-- Large image area --}}
        <div class="relative aspect-[16/10] md:aspect-auto md:min-h-[320px] overflow-hidden">
            <img
                src="{{ $image }}"
                alt="{{ $title }}"
                loading="lazy"
                sizes="(max-width: 768px) 100vw, 50vw"
                class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-105"
            />
            {{-- Category badge overlaid on image --}}
            <span class="absolute top-4 left-4 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold text-white shadow-sm"
                  style="background: var(--primary-color, #10b981);">
                {{ $category }}
            </span>
        </div>

        {{-- Content area --}}
        <div class="flex flex-col justify-center p-6 md:p-8">
            <time datetime="{{ $date }}" class="text-sm text-gray-500 mb-3">
                {{ $formattedDate }}
            </time>
            <h3 class="text-xl md:text-2xl font-bold text-gray-900 leading-tight mb-3 group-hover:text-emerald-600 transition-colors duration-200"
                style="font-family: var(--font-display);">
                {{ $title }}
            </h3>
            <p class="text-gray-600 text-sm md:text-base leading-relaxed line-clamp-3">
                {{ $excerpt }}
            </p>
            <span class="mt-4 inline-flex items-center text-sm font-medium gap-1 transition-colors duration-200"
                  style="color: var(--primary-color, #10b981);">
                Baca selengkapnya
                <span class="material-symbols-outlined text-base transition-transform duration-200 group-hover:translate-x-1">arrow_forward</span>
            </span>
        </div>
    </div>
</a>
@else
{{-- Regular variant: compact card for grid display (Requirement 9.3) --}}
<a href="/berita/{{ $slug }}" class="group block hover-lift rounded-2xl overflow-hidden bg-white border border-gray-100 shadow-sm h-full">
    {{-- Image with category badge --}}
    <div class="relative aspect-[16/10] overflow-hidden">
        <img
            src="{{ $image }}"
            alt="{{ $title }}"
            loading="lazy"
            sizes="(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw"
            class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-105"
        />
        {{-- Category badge --}}
        <span class="absolute top-3 left-3 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold text-white shadow-sm"
              style="background: var(--primary-color, #10b981);">
            {{ $category }}
        </span>
    </div>

    {{-- Content --}}
    <div class="p-5">
        <time datetime="{{ $date }}" class="text-xs text-gray-500">
            {{ $formattedDate }}
        </time>
        <h3 class="mt-2 text-base font-bold text-gray-900 leading-snug line-clamp-2 group-hover:text-emerald-600 transition-colors duration-200"
            style="font-family: var(--font-display);">
            {{ $title }}
        </h3>
        <p class="mt-2 text-sm text-gray-600 leading-relaxed line-clamp-2">
            {{ $excerpt }}
        </p>
    </div>
</a>
@endif
