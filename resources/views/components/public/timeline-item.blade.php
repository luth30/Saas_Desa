{{--
  Timeline Item Component

  Renders a single timeline node for the APBDes budget timeline visualization.
  Includes a vertical line connector, status indicator dot, and content area.

  Props:
    - $title       (string, required)  The timeline item title (e.g. program name)
    - $date        (string, required)  Date or period label
    - $description (string, required)  Brief description of the timeline activity
    - $status      (string, required)  One of: 'completed', 'in_progress', 'pending'

  Usage (via @include in Livewire views):
    @include('components.public.timeline-item', [
        'title' => 'Pembangunan Jalan Desa',
        'date' => 'Januari 2024',
        'description' => 'Pembangunan jalan desa sepanjang 2km',
        'status' => 'completed',
    ])

  @see Requirements 6.3, 14.1, 14.2
--}}
@props([
    'title',
    'date',
    'description',
    'status' => 'pending',
])

@php
    $dotStyles = match ($status) {
        'completed'   => 'bg-emerald-500 ring-4 ring-emerald-100',
        'in_progress' => 'bg-yellow-500 ring-4 ring-yellow-100',
        default       => 'bg-gray-300 ring-4 ring-gray-100',
    };

    $lineStyles = match ($status) {
        'completed'   => 'bg-emerald-200',
        'in_progress' => 'bg-yellow-200',
        default       => 'bg-gray-200',
    };

    $badgeStyles = match ($status) {
        'completed'   => 'bg-emerald-100 text-emerald-700',
        'in_progress' => 'bg-yellow-100 text-yellow-700',
        default       => 'bg-gray-100 text-gray-600',
    };

    $badgeLabel = match ($status) {
        'completed'   => 'Selesai',
        'in_progress' => 'Berjalan',
        default       => 'Menunggu',
    };
@endphp

<div class="relative pl-8 pb-8 last:pb-0 group">
    {{-- Vertical line connector --}}
    <div class="absolute left-[11px] top-6 bottom-0 w-0.5 {{ $lineStyles }} group-last:hidden"></div>

    {{-- Status indicator dot --}}
    <div class="absolute left-0 top-1.5 w-[22px] h-[22px] rounded-full {{ $dotStyles }} flex items-center justify-center">
        @if ($status === 'completed')
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        @elseif ($status === 'in_progress')
            <div class="w-2 h-2 bg-white rounded-full animate-pulse"></div>
        @endif
    </div>

    {{-- Content --}}
    <div class="premium-card p-4 rounded-xl transition-all duration-200 hover:shadow-md">
        <div class="flex items-start justify-between gap-3 mb-1">
            <h4 class="text-sm font-semibold text-slate-800" style="font-family: var(--font-display);">
                {{ $title }}
            </h4>
            <span class="shrink-0 text-[11px] font-medium px-2 py-0.5 rounded-full {{ $badgeStyles }}">
                {{ $badgeLabel }}
            </span>
        </div>

        <p class="text-xs text-slate-500 mb-2">{{ $date }}</p>

        <p class="text-sm text-slate-600 leading-relaxed">{{ $description }}</p>
    </div>
</div>
