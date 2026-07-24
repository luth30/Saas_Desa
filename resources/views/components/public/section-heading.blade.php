{{--
  Section Heading Component

  Renders a consistent section heading with Sora font, optional subtitle,
  configurable alignment, and scroll-reveal animation wrapper.

  Usage (standalone):
    <x-public.section-heading title="Statistik Desa" subtitle="Data terkini" />

  Usage (inside Livewire view via @include):
    @include('components.public.section-heading', ['title' => 'Statistik Desa', 'subtitle' => 'Data terkini'])

  Props:
    - $title    (string, required)           Main heading text rendered in Sora font
    - $subtitle (string|null, optional)      Descriptive text below the heading
    - $align    (string, default 'center')   Text alignment: 'left', 'center', or 'right'

  @see resources/css/app.css → .scroll-reveal, font-display (Sora)
--}}
@props([
    'title',
    'subtitle' => null,
    'align' => 'center',
])

@php
    $alignmentClasses = match ($align) {
        'left' => 'text-left',
        'right' => 'text-right',
        default => 'text-center',
    };
@endphp

<div class="scroll-reveal {{ $alignmentClasses }} mb-12">
    <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 font-display">
        {{ $title }}
    </h2>

    @if ($subtitle)
        <p class="mt-4 text-lg text-gray-600 max-w-2xl {{ $align === 'center' ? 'mx-auto' : '' }}">
            {{ $subtitle }}
        </p>
    @endif
</div>
