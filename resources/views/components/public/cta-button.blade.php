{{--
  CTA Button Component (Public Website)

  A styled call-to-action button/anchor using the tenant primary color.
  Supports primary (filled) and secondary (outlined) variants with
  optional Material Symbols icon and hover animation.

  Props:
    - $href     (string)              URL for the anchor link
    - $label    (string)              Button text label
    - $icon     (string|null)         Material Symbols icon name (optional)
    - $variant  (string, default 'primary')  Visual variant: 'primary' or 'secondary'

  Usage:
    @include('components.public.cta-button', [
        'href' => '/berita',
        'label' => 'Lihat Semua Berita',
        'icon' => 'arrow_forward',
        'variant' => 'primary',
    ])
--}}
@props([
    'href',
    'label',
    'icon' => null,
    'variant' => 'primary',
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[44px] rounded-xl font-semibold text-sm tracking-wide transition-all duration-300 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2';

    $variantClasses = match ($variant) {
        'secondary' => 'border-2 hover:scale-105 hover:shadow-lg',
        default     => 'text-white hover:scale-105 hover:shadow-xl hover:-translate-y-0.5',
    };
@endphp

<a href="{{ $href }}"
   @class([$baseClasses, $variantClasses])
   @if ($variant === 'primary')
       style="background: var(--primary-color); box-shadow: 0 4px 14px -3px color-mix(in srgb, var(--primary-color) 40%, transparent);"
       onmouseover="this.style.boxShadow='0 12px 28px -6px color-mix(in srgb, var(--primary-color) 50%, transparent)'"
       onmouseout="this.style.boxShadow='0 4px 14px -3px color-mix(in srgb, var(--primary-color) 40%, transparent)'"
   @else
       style="border-color: var(--primary-color); color: var(--primary-color);"
       onmouseover="this.style.background='color-mix(in srgb, var(--primary-color) 8%, transparent)'; this.style.boxShadow='0 8px 20px -6px color-mix(in srgb, var(--primary-color) 30%, transparent)'"
       onmouseout="this.style.background='transparent'; this.style.boxShadow='none'"
   @endif
>
    @if ($icon)
        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
    @endif
    <span>{{ $label }}</span>
</a>
