@props([
    'name' => null,
    'model' => null,
    'value' => 0,
    'label' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'min' => 0,
    'max' => null,
    'size' => 'md',
    'id' => null,
    'prefix' => 'Rp',
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $initial = $name !== null ? (int) old($name, $value) : (int) $value;
    $fieldError = $error ?? (
        $name !== null && isset($errors) && $errors->has($name) ? $errors->first($name) : null
    );
    $describedBy = $fieldError !== null
        ? $inputId.'-error'
        : ($hint !== null && $inputId !== null ? $inputId.'-hint' : '');
    $config = [
        'value' => $initial,
        'min' => (int) $min,
        'max' => $max !== null ? (int) $max : null,
    ];
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $height = match ($size) {
        'sm' => 'h-8 text-xs',
        'lg' => 'h-12 text-base',
        default => 'h-10 text-sm',
    };
    $prefixWidth = match ($size) {
        'sm' => 'w-9',
        'lg' => 'w-12',
        default => 'w-11',
    };
    $padding = $prefix !== null ? match ($size) {
        'sm' => 'pl-9 pr-3',
        'lg' => 'pl-12 pr-4',
        default => 'pl-11 pr-3',
    } : 'px-3';
    $stateClasses = $fieldError !== null
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
    $inputClasses = implode(' ', [
        'block w-full rounded-lg border bg-white text-slate-900 shadow-sm tabular-nums',
        'placeholder:text-slate-400 focus:outline-none focus:ring-2',
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $height,
        $padding,
        $stateClasses,
    ]);
    $displayFallback = number_format($initial, 0, ',', '.');
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label @if ($inputId !== null) for="{{ $inputId }}" @endif class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative" x-data="rupiahInput(@js($config))">
        @if ($prefix !== null)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex {{ $prefixWidth }} items-center justify-center text-sm font-medium text-slate-500">
                {{ $prefix }}
            </span>
        @endif

        <input
            type="text"
            inputmode="numeric"
            autocomplete="off"
            aria-roledescription="Rupiah field"
            x-ref="display"
            x-bind:value="displayValue"
            x-on:input="onInput($event)"
            x-on:blur="onBlur()"
            value="{{ $displayFallback }}"
            @if ($inputId !== null) id="{{ $inputId }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            @if ($fieldError !== null) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}
        >

        @if ($name !== null || $model !== null)
            <input
                type="hidden"
                @if ($name !== null) name="{{ $name }}" @endif
                value="{{ $initial }}"
                x-bind:value="value"
                @if ($model !== null) x-modelable="value" x-model="{{ $model }}" @endif
                @if ($disabled) disabled @endif
            >
        @endif
    </div>

    @if ($fieldError !== null)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint !== null)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
