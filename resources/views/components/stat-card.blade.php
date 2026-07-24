{{--
  <x-stat-card
      label="Total Desa Aktif"
      value="1,240"
      trend="+12%"
      trend-direction="up"
      icon="location_city"
      icon-color="emerald" />

  Premium statistic card used on dashboards. Renders a category icon with
  colored background + ring, a small uppercase label, the headline value
  (Sora bold), and an optional trend pill (emerald=up, rose=down, slate=neutral).

  Props:
    - $label          (string, required)            Caption shown under value
    - $value          (string|null)                 Headline value (e.g. "1,240")
    - $trend          (string|null)                 Trend label (e.g. "+12%", "0%")
    - $trendDirection (up|down|neutral, default up) Direction colors the trend pill
    - $icon           (string|null)                 Material Symbols Outlined name
    - $iconColor      (string, default 'emerald')   Tailwind color name (emerald|blue|rose|amber|indigo|slate)
    - $delay          (string|null)                 Animation delay class (e.g. 'delay-100')

  Slots:
    - default                                       Optional extra content (e.g. progress bar)

  @see resources/css/app.css → .premium-card, .animate-fade-slide-up, .delay-*
--}}
@props([
    'label',
    'value' => null,
    'trend' => null,
    'trendDirection' => 'up',
    'icon' => null,
    'iconColor' => 'emerald',
    'delay' => null,
])

@php
    $iconStyles = [
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50',
        'blue'    => 'bg-blue-50 text-blue-600 ring-1 ring-blue-100/50',
        'rose'    => 'bg-rose-50 text-rose-600 ring-1 ring-rose-100/50',
        'amber'   => 'bg-amber-50 text-amber-600 ring-1 ring-amber-100/50',
        'indigo'  => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100/50',
        'slate'   => 'bg-slate-50 text-slate-600 ring-1 ring-slate-100/50',
    ][$iconColor] ?? 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100/50';

    $trendStyles = match ($trendDirection) {
        'down'    => 'bg-rose-100 text-rose-700',
        'neutral' => 'bg-slate-100 text-slate-500',
        default   => 'bg-emerald-100 text-emerald-700',
    };

    $trendIcon = match ($trendDirection) {
        'down'    => 'trending_down',
        'neutral' => 'remove',
        default   => 'trending_up',
    };
@endphp

<div {{ $attributes->class([
        'premium-card p-5 relative overflow-hidden group animate-fade-slide-up',
        $delay,
    ]) }}>
    <div class="relative z-10">
        <div class="flex justify-between items-start mb-4">
            @if ($icon)
                <div class="p-2.5 rounded-xl {{ $iconStyles }}">
                    <span class="material-symbols-outlined">{{ $icon }}</span>
                </div>
            @else
                <span></span>
            @endif

            @if ($trend !== null)
                <span class="text-[11px] font-bold flex items-center gap-0.5 px-2 py-1 rounded-md {{ $trendStyles }}">
                    <span class="material-symbols-outlined text-[12px]">{{ $trendIcon }}</span>
                    {{ $trend }}
                </span>
            @endif
        </div>

        @if ($value !== null)
            <h3 class="text-2xl font-bold text-slate-800 mb-1"
                style="font-family: var(--font-display);">
                {{ $value }}
            </h3>
        @endif

        <p class="text-xs font-medium text-slate-500">{{ $label }}</p>

        {{ $slot }}
    </div>
</div>
