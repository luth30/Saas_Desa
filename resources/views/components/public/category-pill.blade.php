{{--
  Category Pill Component

  Renders a pill-shaped filter button with active/inactive states for
  category filtering in UMKM and Map sections. Wires a Livewire click
  event to filter content by category.

  Usage (standalone):
    <x-public.category-pill label="Wisata" value="wisata" :active="$category === 'wisata'" />

  Usage (inside Livewire view via @include):
    @include('components.public.category-pill', ['label' => 'Wisata', 'value' => 'wisata', 'active' => $category === 'wisata'])

  Props:
    - $label  (string, required)           Display text for the pill
    - $active (bool, default false)        Whether this pill is currently selected
    - $value  (string, required)           The category value to filter by

  Active state uses tenant primary color background with white text.
  Inactive state uses light gray background with dark text.

  @see Requirement 7.2 (UMKM category filter)
  @see Requirement 14.1, 14.2 (Reusable component architecture)
--}}
@props([
    'label',
    'active' => false,
    'value',
])

<button
    wire:click="$set('category', '{{ $value }}')"
    class="inline-flex items-center px-4 py-2.5 min-h-[44px] rounded-full text-sm font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $active ? 'text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
    @if($active) style="background-color: var(--primary-color); --tw-ring-color: var(--primary-color);" @endif
    @if(!$active) style="--tw-ring-color: var(--primary-color);" @endif
    aria-pressed="{{ $active ? 'true' : 'false' }}"
    role="button"
>
    {{ $label }}
</button>
