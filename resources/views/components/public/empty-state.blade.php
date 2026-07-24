{{--
  Empty State Component

  Renders a centered empty state with a Material Symbols icon, heading, and
  descriptive message. Used as a graceful fallback when no data is available
  for any section (map, budget, UMKM, gallery, news, etc.).

  Usage (standalone):
    <x-public.empty-state icon="article" title="Belum Ada Berita" message="Berita desa akan ditampilkan di sini." />

  Usage (inside Livewire view via @include):
    @include('components.public.empty-state', [
        'icon' => 'article',
        'title' => 'Belum Ada Berita',
        'message' => 'Berita desa akan ditampilkan di sini.',
    ])

  Props:
    - $icon    (string, required)  Material Symbols icon name (e.g. 'map', 'article', 'store')
    - $title   (string, required)  Heading text describing the empty state
    - $message (string, required)  Descriptive message providing context or guidance

  @see Requirements: 5.7, 6.6, 7.7, 8.6, 9.6, 13.6, 14.1, 14.5
--}}
@props([
    'icon',
    'title',
    'message',
])

<div class="flex flex-col items-center justify-center py-16 px-6 text-center">
    {{-- Icon --}}
    <div class="flex items-center justify-center w-20 h-20 rounded-full bg-gray-100 mb-6">
        <span class="material-symbols-outlined text-4xl text-gray-400">{{ $icon }}</span>
    </div>

    {{-- Heading --}}
    <h3 class="text-xl font-semibold text-gray-700 font-display mb-2">
        {{ $title }}
    </h3>

    {{-- Message --}}
    <p class="text-gray-500 max-w-md leading-relaxed">
        {{ $message }}
    </p>
</div>
