{{--
  <x-form-input
      name="email"
      label="Email"
      type="email"
      placeholder="nama@desa.id"
      :value="old('email')"
      :error="$errors->first('email')"
      required />

  Standardized form field combining <label>, <input>, optional helper text,
  and an error message slot. Pulls from $errors automatically when the
  $error prop is omitted (uses the value bag bound to $name).

  Props:
    - $name        (string, required)         Input name attribute (also used as default id)
    - $label       (string|null)              Visible label above the input
    - $type        (string, default 'text')   HTML input type
    - $placeholder (string|null)              Placeholder text
    - $value       (mixed, default null)      Initial value (use old() at the call-site)
    - $required    (bool, default false)      Adds aria-required + visual asterisk
    - $hint        (string|null)              Helper text below the input
    - $error       (string|null)              Override for displaying an inline error (otherwise read from $errors)
    - $id          (string|null)              Override the input id (defaults to $name)

  Any additional attributes (autocomplete, wire:model, x-..., min, max, step,
  pattern, etc.) are forwarded onto the <input> element.
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'placeholder' => null,
    'value' => null,
    'required' => false,
    'hint' => null,
    'error' => null,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $resolvedError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $hasError = filled($resolvedError);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $inputId }}"
               class="text-xs font-semibold text-slate-700 tracking-wide">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input type="{{ $type }}"
           id="{{ $inputId }}"
           name="{{ $name }}"
           @if (! is_null($value)) value="{{ $value }}" @endif
           @if ($placeholder) placeholder="{{ $placeholder }}" @endif
           @if ($required) required aria-required="true" @endif
           @if ($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
           {{ $attributes->class([
                'w-full px-4 py-2.5 rounded-xl border bg-white text-sm text-slate-800 placeholder:text-slate-400 transition-all outline-none',
                'border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20' => ! $hasError,
                'border-rose-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20' => $hasError,
            ]) }}>

    @if ($hint && ! $hasError)
        <p class="text-[11px] text-slate-500">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $inputId }}-error" class="text-[11px] font-medium text-rose-600 flex items-center gap-1">
            <span class="material-symbols-outlined text-[14px]">error</span>
            {{ $resolvedError }}
        </p>
    @endif
</div>
