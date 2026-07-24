{{--
  <x-modal name="confirm-delete" title="Hapus Tenant" max-width="lg">
    Modal body content...

    <x-slot:footer>
        <x-primary-button variant="ghost" @click="open = false">Batal</x-primary-button>
        <x-primary-button>Konfirmasi</x-primary-button>
    </x-slot:footer>
  </x-modal>

  Open / close from anywhere with:
    - JS:       window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-delete' }))
    - Livewire: $dispatch('open-modal', 'confirm-delete')
    - Inline:   <button @click="$dispatch('open-modal', 'confirm-delete')">Open</button>

  Powered by Alpine.js (bundled with Livewire 3). Supports closing via the
  backdrop click, the close button, or pressing Escape.

  Props:
    - $name      (string, required)              Unique identifier listened to by 'open-modal' / 'close-modal' events
    - $title     (string|null)                   Optional title rendered in the header
    - $maxWidth  (sm|md|lg|xl|2xl, default 'lg') Tailwind size for the panel max-width
    - $closeable (bool, default true)            When false, hides the close button and ignores Esc/backdrop clicks

  Slots:
    - default                                    Body content
    - $footer (named, optional)                  Action row pinned to the bottom
--}}
@props([
    'name',
    'title' => null,
    'maxWidth' => 'lg',
    'closeable' => true,
])

@php
    $maxWidthClass = [
        'sm'  => 'max-w-sm',
        'md'  => 'max-w-md',
        'lg'  => 'max-w-lg',
        'xl'  => 'max-w-xl',
        '2xl' => 'max-w-2xl',
    ][$maxWidth] ?? 'max-w-lg';
@endphp

<div x-data="{ open: false }"
     x-show="open"
     x-cloak
     @open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     @close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     @keydown.escape.window="@js($closeable) && (open = false)"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4"
     style="display: none;">

    {{-- Backdrop --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="@js($closeable) && (open = false)"
         class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

    {{-- Panel --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         {{ $attributes->class([
                'relative w-full bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden',
                $maxWidthClass,
            ]) }}
         role="dialog" aria-modal="true">

        @if ($title || $closeable)
            <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100">
                @if ($title)
                    <h3 class="text-lg font-bold text-slate-800"
                        style="font-family: var(--font-display);">
                        {{ $title }}
                    </h3>
                @else
                    <span></span>
                @endif

                @if ($closeable)
                    <button type="button"
                            @click="open = false"
                            class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg"
                            aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                @endif
            </header>
        @endif

        <div class="px-6 py-5 text-sm text-slate-700">
            {{ $slot }}
        </div>

        @isset($footer)
            <footer class="flex justify-end items-center gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                {{ $footer }}
            </footer>
        @endisset
    </div>
</div>
