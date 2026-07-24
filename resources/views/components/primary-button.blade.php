{{--
  <x-primary-button>Tambah Desa</x-primary-button>
  <x-primary-button icon="add" variant="primary">Tambah Desa</x-primary-button>
  <x-primary-button :href="route('super-admin.tenants.create')" icon="add">Tambah Desa</x-primary-button>

  Primary call-to-action button. Renders an <a> when $href is set, otherwise
  a <button>. Supports three visual variants:

    - primary   : emerald-600 background, hover lifts + emerald glow shadow
    - secondary : white background with slate border, subtle hover
    - ghost     : transparent, slate text, light hover background

  Props:
    - $type     (string, default 'button')   Used for <button> only
    - $href     (string|null)                When set renders as <a>
    - $icon     (string|null)                Material Symbols Outlined name shown before slot
    - $variant  (primary|secondary|ghost, default 'primary')
    - $disabled (bool, default false)        Adds disabled state styles

  @see .kiro/specs/smart-village-platform/design.md → "Component Patterns" → Primary CTA
--}}
@props([
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'variant' => 'primary',
    'disabled' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm transition-all shadow-sm';

    $variants = [
        'primary'   => 'bg-emerald-600 text-white hover:bg-emerald-500 hover:shadow-lg hover:shadow-emerald-500/30 hover:-translate-y-0.5',
        'secondary' => 'bg-white text-slate-700 border border-slate-200 hover:border-emerald-300 hover:text-emerald-700 hover:-translate-y-0.5',
        'ghost'     => 'bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-800 shadow-none',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];

    $disabledClass = $disabled
        ? 'opacity-50 cursor-not-allowed pointer-events-none hover:transform-none hover:shadow-sm'
        : '';
@endphp

@if ($href)
    <a href="{{ $href }}"
       @if ($disabled) aria-disabled="true" tabindex="-1" @endif
       {{ $attributes->class([$base, $variantClass, $disabledClass]) }}>
        @if ($icon)
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}"
            @if ($disabled) disabled @endif
            {{ $attributes->class([$base, $variantClass, $disabledClass]) }}>
        @if ($icon)
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
        {{ $slot }}
    </button>
@endif
