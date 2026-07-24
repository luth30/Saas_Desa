{{--
  Tourism Card Component

  Renders a cinematic image card with overlay text in a travel-magazine style.
  On hover, the image zooms in smoothly and the overlay becomes more visible.

  Props:
    - $image       (string, required) URL of the tourism spot image
    - $title       (string, required) Name of the tourism spot
    - $description (string, required) Brief description of the tourism spot

  Usage (via @include in Livewire views):
    @include('components.public.tourism-card', [
        'image' => $spot['image'],
        'title' => $spot['title'],
        'description' => $spot['description'],
    ])

  Requirements: 8.2, 8.3, 14.1, 14.2
--}}
@props([
    'image',
    'title',
    'description',
])

<div class="group relative overflow-hidden rounded-2xl cursor-pointer aspect-[4/5] sm:aspect-[3/4]">
    {{-- Image with hover zoom effect (300ms transition per Requirement 8.3) --}}
    <img
        src="{{ $image }}"
        alt="{{ $title }}"
        loading="lazy"
        sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
        class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 ease-out group-hover:scale-110"
    />

    {{-- Gradient overlay from bottom for text readability (increases on hover per Requirement 8.3) --}}
    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent transition-opacity duration-300 group-hover:from-black/80 group-hover:via-black/30"></div>

    {{-- Overlay text at bottom (travel-magazine style per Requirement 8.2) --}}
    <div class="absolute inset-x-0 bottom-0 p-5 sm:p-6 flex flex-col justify-end">
        <h3 class="text-white text-lg sm:text-xl font-bold leading-tight mb-1.5"
            style="font-family: var(--font-display);">
            {{ $title }}
        </h3>
        <p class="text-white/80 text-sm leading-relaxed line-clamp-2 transition-opacity duration-300 opacity-80 group-hover:opacity-100">
            {{ $description }}
        </p>
    </div>
</div>
