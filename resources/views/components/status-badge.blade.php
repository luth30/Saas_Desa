{{--
  <x-status-badge status="active" label="Aktif" :pulsing="true" />

  Pill-shaped status indicator used in tables and list rows. Tokenized colors
  match the design system: emerald (active), amber (setup/warning),
  rose (critical/expired), slate (inactive/neutral).

  Props:
    - $status   (active|inactive|setup|warning|critical, default 'active')
    - $label    (string, required)   Visible caption (e.g. "Aktif", "Expiring Soon")
    - $pulsing  (bool, default false) Animates the leading dot

  @see .kiro/specs/smart-village-platform/design.md → "Component Patterns" → Status Badge
--}}
@props([
    'status' => 'active',
    'label',
    'pulsing' => false,
])

@php
    $palette = [
        'active'   => 'bg-emerald-50 text-emerald-700 border-emerald-200/50',
        'setup'    => 'bg-amber-50 text-amber-700 border-amber-200/50',
        'warning'  => 'bg-amber-50 text-amber-700 border-amber-200/50',
        'critical' => 'bg-rose-50 text-rose-700 border-rose-200/50',
        'inactive' => 'bg-slate-50 text-slate-600 border-slate-200/50',
    ][$status] ?? 'bg-slate-50 text-slate-600 border-slate-200/50';

    $dotColor = match ($status) {
        'active'            => '#10b981',
        'setup', 'warning'  => '#f59e0b',
        'critical'          => '#f43f5e',
        default             => '#94a3b8',
    };
@endphp

<span {{ $attributes->class([
        'inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm',
        $palette,
    ]) }}>
    <span @class([
            'w-1.5 h-1.5 rounded-full',
            'animate-pulse' => $pulsing,
        ])
        style="background-color: {{ $dotColor }};"></span>
    {{ $label }}
</span>
