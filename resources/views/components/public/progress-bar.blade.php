{{--
  Progress Bar Component

  Animated progress bar for the APBDes budget section. Animates width from 0%
  to the clamped percentage value on viewport entry using IntersectionObserver.

  Props:
    - $percentage  (numeric, required)       The progress percentage (clamped 0–100)
    - $label       (string, required)        Descriptive label shown alongside the bar
    - $color       (string, default 'green') Color theme: 'green' (on-track), 'yellow' (behind), 'red' (over-budget)

  Usage:
    @include('components.public.progress-bar', [
        'percentage' => 75,
        'label' => 'Pembangunan Jalan',
        'color' => 'green',
    ])
--}}
@props([
    'percentage',
    'label',
    'color' => 'green',
])

@php
    $clamped = max(0, min(100, (float) $percentage));

    $barColors = [
        'green'  => 'bg-emerald-500',
        'yellow' => 'bg-amber-400',
        'red'    => 'bg-rose-500',
    ];

    $trackColors = [
        'green'  => 'bg-emerald-100',
        'yellow' => 'bg-amber-100',
        'red'    => 'bg-rose-100',
    ];

    $textColors = [
        'green'  => 'text-emerald-700',
        'yellow' => 'text-amber-700',
        'red'    => 'text-rose-700',
    ];

    $barColor   = $barColors[$color] ?? $barColors['green'];
    $trackColor = $trackColors[$color] ?? $trackColors['green'];
    $textColor  = $textColors[$color] ?? $textColors['green'];
@endphp

<div
    class="scroll-reveal"
    x-data="scrollReveal"
    x-bind="trigger"
>
    <div class="flex items-center justify-between mb-1.5">
        <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
        <span class="text-sm font-semibold {{ $textColor }}">{{ number_format($clamped, 0) }}%</span>
    </div>

    <div class="w-full h-3 rounded-full {{ $trackColor }} overflow-hidden">
        <div
            class="h-full rounded-full {{ $barColor }} transition-all duration-1000 ease-out"
            x-bind:style="revealed ? 'width: {{ $clamped }}%' : 'width: 0%'"
        ></div>
    </div>
</div>
