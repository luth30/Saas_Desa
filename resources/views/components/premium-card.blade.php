{{--
  <x-premium-card>
    Slot content
  </x-premium-card>

  Premium card surface used across the Super Admin Console.
  Renders a white panel with 20px border radius, subtle border + shadow, and a
  hover lift transform (translate-y -4px + emerald-tinted border).

  Props:
    - $as     (string, default 'div')   HTML tag to render (e.g. 'section', 'article')
    - $padded (bool,   default true)    when true adds responsive padding (p-6)

  Any extra HTML attributes (class, id, role, wire:..., x-...) are forwarded
  via $attributes.

  @see resources/css/app.css → .premium-card
  @see .kiro/specs/smart-village-platform/design.md → "Component Patterns"
--}}
@props([
    'as' => 'div',
    'padded' => true,
])

<{{ $as }} {{ $attributes->class([
        'premium-card',
        'p-6' => $padded,
    ]) }}>
    {{ $slot }}
</{{ $as }}>
