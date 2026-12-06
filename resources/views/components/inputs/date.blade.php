@props([
    'name',
    'label' => null,
    'value' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => true,
    'placeholder' => 'YYYY-MM-DD',
    'min' => null,
    'max' => null,
    'size' => 'md',
    'id' => null,
    'wrapperClass' => '',
    'calendarClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $sizeClasses = match ($size) {
        'sm' => 'h-8 pl-9 pr-8 text-xs',
        'lg' => 'h-12 pl-12 pr-11 text-base',
        default => 'h-10 pl-11 pr-10 text-sm',
    };
    $inputClasses = implode(' ', [
        'hs-datepicker block w-full rounded-lg border bg-white text-slate-900 shadow-sm',
        $sizeClasses,
        'placeholder:text-slate-400 focus:outline-none focus:ring-2',
        'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $stateClasses,
    ]);

    $config = json_encode(array_filter([
        'dateFormat' => 'YYYY-MM-DD',
        'dateLocale' => 'id',
        'inputModeOptions' => [
            'dateSeparator' => '-',
            'closeOnSelect' => true,
        ],
        'applyUtilityClasses' => true,
        'firstWeekday' => 1,
        'locale' => [
            'months' => [
                'short' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                'long' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            ],
            'weekdays' => [
                'short' => ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                'long' => ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            ],
        ],
        'dateMin' => $min,
        'dateMax' => $max,
        'styles' => $calendarClass !== '' ? ['calendar' => $calendarClass] : null,
    ], static fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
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
        <span @class([
            'pointer-events-none absolute inset-y-0 left-0 flex items-center justify-center text-slate-400',
            'w-9' => $size === 'sm',
            'w-11' => $size === 'md',
            'w-12' => $size === 'lg',
        ])>
            <x-icon name="calendar" :class="$size === 'sm' ? 'size-4' : 'size-5'" />
        </span>

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            data-hs-datepicker='{{ $config }}'
            @if ($readonly) readonly @endif
            @if ($disabled) disabled @endif
            @if ($required) required @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            x-bind:aria-invalid="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}] ? 'true' : null"
            {{ $attributes->merge(['class' => $inputClasses]) }}
        >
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
