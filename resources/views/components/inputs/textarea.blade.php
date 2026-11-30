@props([
    'name',
    'label' => null,
    'value' => null,
    'error' => null,
    'hint' => null,
    'rows' => 4,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'placeholder' => null,
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
    $textareaClasses = implode(' ', [
        'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm',
        'placeholder:text-slate-400 focus:outline-none focus:ring-2',
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $stateClasses,
    ]);
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
        @if ($disabled) disabled @endif
        @if ($readonly) readonly @endif
        @if ($required) required @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($fieldError) aria-invalid="true" @endif
        x-bind:aria-invalid="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'true' : null"
        x-bind:class="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
        {{ $attributes->merge(['class' => $textareaClasses]) }}
    >{{ old($name, $value) }}</textarea>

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
