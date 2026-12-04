@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'placeholder' => null,
    'autocomplete' => null,
    'id' => null,
    'icon' => null,
    'size' => 'md',
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $resolvedAutocomplete = $autocomplete ?? match ($type) {
        'email' => 'email',
        'password' => 'current-password',
        'tel' => 'tel',
        default => null,
    };
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $height = match ($size) {
        'sm' => 'h-8 text-xs',
        'lg' => 'h-12 text-base',
        default => 'h-10 text-sm',
    };
    $iconWidth = match ($size) {
        'sm' => 'w-9',
        'lg' => 'w-12',
        default => 'w-11',
    };
    $iconPadding = isset($icon) ? match ($size) {
        'sm' => 'pl-9',
        'lg' => 'pl-12',
        default => 'pl-11',
    } : 'pl-3';
    $passwordPadding = $type === 'password' ? ($size === 'sm' ? 'pr-10' : 'pr-12') : 'pr-3';
    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
    $inputClasses = implode(' ', [
        'block w-full rounded-lg border bg-white text-slate-900 shadow-sm',
        'placeholder:text-slate-400 focus:outline-none focus:ring-2',
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $height,
        $iconPadding,
        $passwordPadding,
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

    <div class="relative">
        @if (isset($icon))
            <span class="pointer-events-none absolute inset-y-0 left-0 flex {{ $iconWidth }} items-center justify-center text-slate-400">
                {{ $icon }}
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
            @if ($resolvedAutocomplete !== null) autocomplete="{{ $resolvedAutocomplete }}" @endif
            @if ($disabled) disabled @endif
            @if ($readonly) readonly @endif
            @if ($required) required @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            x-bind:aria-invalid="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'true' : null"
            x-bind:class="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25' : ''"
            {{ $attributes->merge(['class' => $inputClasses]) }}
        >

        @if ($type === 'password')
            <button
                type="button"
                data-hs-toggle-password='{"target": "#{{ $inputId }}"}'
                class="absolute {{ $size === 'sm' ? 'inset-y-0.5 w-8' : 'inset-y-1 w-10' }} right-1 flex items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 hs-active:text-emerald-700 motion-safe:duration-150"
                aria-label="{{ $label ? __('components.input.show_named_password', ['label' => Str::lower($label)]) : __('components.input.show_password') }}"
            >
                <svg class="size-5 hs-active:hidden" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    <circle cx="12" cy="12" r="2.75" stroke="currentColor" stroke-width="1.7"/>
                </svg>
                <svg class="hidden size-5 hs-active:block" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 3l18 18M10.6 6.1A9.6 9.6 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-2.9 3.5M6.4 7.9A17.4 17.4 0 0 0 2.5 12S6 18 12 18a9.7 9.7 0 0 0 3.2-.55" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                </svg>
            </button>
        @endif
    </div>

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
