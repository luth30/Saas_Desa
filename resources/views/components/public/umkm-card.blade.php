{{--
  UMKM Card Component

  Renders a modern business card for UMKM entries with logo/placeholder,
  business info, category badge, and WhatsApp CTA button.

  Phone normalization logic:
    - Strip spaces and dashes
    - Remove leading + if present
    - Convert leading 0 to 62 (Indonesian country code)
    - If already starts with 62, keep as-is
    - Output: https://wa.me/62{digits}

  Props:
    - $name        (string, required) Business name
    - $owner       (string, required) Owner name
    - $category    (string, required) Business category
    - $logo        (string|null)      Logo URL or null for placeholder
    - $description (string, required) Business description
    - $phone       (string, required) Phone number in any Indonesian format

  Usage (via @include in Livewire views):
    @include('components.public.umkm-card', [
        'name' => $umkm->name,
        'owner' => $umkm->owner_name,
        'category' => $umkm->category,
        'logo' => $umkm->logo,
        'description' => $umkm->description,
        'phone' => $umkm->phone,
    ])

  Requirements: 7.1, 7.3, 7.4, 14.1, 14.2
--}}
@props([
    'name',
    'owner',
    'category',
    'logo' => null,
    'description',
    'phone',
])

@php
    // Phone normalization: strip spaces/dashes, convert leading 0 to 62, handle +62
    $normalized = preg_replace('/[\s\-]/', '', $phone ?? '');
    $normalized = ltrim($normalized, '+');
    if (str_starts_with($normalized, '0')) {
        $normalized = '62' . substr($normalized, 1);
    }
    // Ensure it starts with 62
    if (!str_starts_with($normalized, '62')) {
        $normalized = '62' . $normalized;
    }
    $waLink = 'https://wa.me/' . $normalized;
@endphp

<div class="hover-lift bg-white rounded-2xl overflow-hidden border border-gray-100 flex flex-col h-full">
    {{-- Logo / Placeholder --}}
    <div class="relative p-5 pb-0 flex items-center gap-4">
        @if ($logo)
            <img
                src="{{ $logo }}"
                alt="{{ $name }}"
                loading="lazy"
                sizes="56px"
                class="w-14 h-14 rounded-xl object-cover flex-shrink-0 border border-gray-100"
            />
        @else
            <div class="w-14 h-14 rounded-xl flex-shrink-0 flex items-center justify-center text-white font-bold text-lg"
                 style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color, var(--primary-color)));">
                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
            </div>
        @endif

        {{-- Category badge --}}
        <span class="absolute top-4 right-4 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-white"
              style="background-color: var(--primary-color);">
            {{ $category }}
        </span>
    </div>

    {{-- Business info --}}
    <div class="p-5 flex-1 flex flex-col">
        <h3 class="text-gray-900 font-bold text-base leading-tight mb-1"
            style="font-family: var(--font-display);">
            {{ $name }}
        </h3>
        <p class="text-gray-500 text-sm mb-2">{{ $owner }}</p>
        <p class="text-gray-600 text-sm leading-relaxed line-clamp-3 mb-4 flex-1">
            {{ $description }}
        </p>

        {{-- WhatsApp CTA --}}
        <a href="{{ $waLink }}"
           target="_blank"
           rel="noopener noreferrer"
           class="inline-flex items-center justify-center gap-2 w-full px-4 py-3 min-h-[44px] rounded-xl text-sm font-semibold text-white transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5"
           style="background-color: #25D366;">
            {{-- WhatsApp SVG icon --}}
            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span>Hubungi via WhatsApp</span>
        </a>
    </div>
</div>
