{{--
  Stat Card Component

  Renders a glassmorphism card with a Material Symbols icon, an animated counter
  target value, and a descriptive label. Wires the Alpine.js counter component
  to animate from 0 to the target value on viewport entry.

  Props:
    - $icon   (string, required)        Material Symbols icon name (e.g. 'groups', 'store')
    - $value  (int|string, required)    The target number for the counter animation
    - $label  (string, required)        Descriptive label below the counter value
    - $delay  (int, default 0)          Staggered animation delay in milliseconds

  Usage:
    @include('components.public.stat-card', [
        'icon' => 'groups',
        'value' => 1500,
        'label' => 'Total Penduduk',
        'delay' => 100,
    ])

  @see resources/js/public/counter.js → Alpine.data('counter')
  @see resources/css/app.css → .glass-panel
--}}
@props([
    'icon',
    'value',
    'label',
    'delay' => 0,
])

<div
    class="glass-panel rounded-2xl p-6 text-center transition-all duration-300 hover:scale-105 hover:shadow-xl scroll-reveal"
    style="{{ $delay ? 'transition-delay: ' . $delay . 'ms;' : '' }}"
>
    {{-- Material Symbols Icon --}}
    <div class="mb-3 flex items-center justify-center">
        <span class="material-symbols-outlined text-4xl text-[var(--primary-color)]">
            {{ $icon }}
        </span>
    </div>

    {{-- Animated Counter Value --}}
    <div
        x-data="counter"
        data-target="{{ $value }}"
        class="mb-2"
    >
        <span
            x-text="display"
            class="text-3xl md:text-4xl font-bold text-gray-900 font-display"
        >0</span>
    </div>

    {{-- Descriptive Label --}}
    <p class="text-sm text-gray-600 font-medium">
        {{ $label }}
    </p>
</div>
