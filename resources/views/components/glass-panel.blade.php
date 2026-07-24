{{--
  <x-glass-panel>
    Slot content
  </x-glass-panel>

  Frosted glass panel for major content sections (analytics, hero callouts).
  Uses the .glass-panel utility class (semi-transparent white + backdrop blur)
  with rounded-3xl by default.

  Props:
    - $as       (string, default 'section')   HTML tag to render
    - $rounded  (string, default 'rounded-3xl') Tailwind radius class
    - $padded   (bool,   default true)        when true adds p-6 sm:p-8

  Any extra HTML attributes (class, wire:..., x-...) are forwarded.

  @see resources/css/app.css → .glass-panel
--}}
@props([
    'as' => 'section',
    'rounded' => 'rounded-3xl',
    'padded' => true,
])

<{{ $as }} {{ $attributes->class([
        'glass-panel',
        $rounded,
        'p-6 sm:p-8' => $padded,
    ]) }}>
    {{ $slot }}
</{{ $as }}>
