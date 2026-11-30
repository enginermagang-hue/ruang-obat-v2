@props([
    'name',
    'label' => null,
    'value' => null,
    'min' => 0,
    'max' => null,
    'step' => 1,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'size' => 'compact',
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $isCompact = $size === 'compact';
    $config = json_encode(array_filter([
        'min' => (float) $min,
        'max' => $max !== null ? (float) $max : null,
        'step' => (float) $step,
    ], static fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $height = $isCompact ? 'h-8 text-xs' : 'h-10 text-sm';
    $buttonWidth = $isCompact ? 'w-7' : 'w-9';
    $stateClasses = $fieldError
        ? 'border-red-400 focus-within:border-red-500 focus-within:ring-red-500/25'
        : 'border-slate-300 focus-within:border-emerald-600 focus-within:ring-emerald-600/25';
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </label>
    @endif

    <div
        data-hs-input-number='{{ $config }}'
        class="inline-flex items-stretch overflow-hidden rounded-lg border bg-white shadow-sm focus-within:ring-2 {{ $stateClasses }}"
    >
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            inputmode="decimal"
            aria-roledescription="Number field"
            data-hs-input-number-input
            value="{{ old($name, $value ?? $min) }}"
            @if ($disabled) disabled @endif
            @if ($required) required @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            class="{{ $height }} w-20 border-0 bg-transparent px-2 text-center tabular-nums text-slate-900 focus:ring-0 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500"
        >

        <div class="flex shrink-0 border-l border-slate-200">
            <button
                type="button"
                tabindex="-1"
                data-hs-input-number-decrement
                aria-label="Kurangi nilai"
                class="{{ $buttonWidth }} {{ $height }} flex items-center justify-center border-r border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 disabled:cursor-not-allowed disabled:opacity-40"
                @disabled($disabled)
            >
                <x-icon name="minus" class="size-3.5" />
            </button>
            <button
                type="button"
                tabindex="-1"
                data-hs-input-number-increment
                aria-label="Tambah nilai"
                class="{{ $buttonWidth }} {{ $height }} flex items-center justify-center text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 disabled:cursor-not-allowed disabled:opacity-40"
                @disabled($disabled)
            >
                <x-icon name="plus" class="size-3.5" />
            </button>
        </div>
    </div>

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
