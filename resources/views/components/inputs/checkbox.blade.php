@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
    'error' => null,
    'hint' => null,
    'disabled' => false,
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $isChecked = (bool) old($name, $checked);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
@endphp

<div class="{{ $wrapperClass }}">
    <label for="{{ $inputId }}" class="inline-flex items-start gap-2.5 text-sm text-slate-700">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($isChecked)
            @if ($disabled) disabled @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            x-bind:aria-invalid="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'true' : null"
            x-bind:class="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
            {{ $attributes->merge(['class' => 'mt-0.5 size-4 rounded border-slate-300 text-emerald-600 shadow-sm focus:border-emerald-600 focus:ring-emerald-600/30 disabled:cursor-not-allowed disabled:opacity-60']) }}
        >
        <span>{{ $label }}</span>
    </label>

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @else
        <p
            id="{{ $inputId }}-error"
            x-show="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}]"
            x-cloak
            x-text="typeof errors !== 'undefined' ? errors[{{ Js::from($name) }}]?.[0] : ''"
            class="mt-1.5 text-sm text-red-600"
        ></p>
        @if ($hint)
            <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
        @endif
    @endif
</div>
