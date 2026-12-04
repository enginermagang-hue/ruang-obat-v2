{{-- Props `preline`, `idExpression`, `invalid`, `describedBy` dipakai untuk konteks dinamis (x-for). `$attributes` menempel pada wrapper Preline, bukan wrapper terluar. --}}
@props([
    'name' => null,
    'label' => null,
    'value' => null,
    'min' => 0,
    'max' => null,
    'step' => 1,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'size' => 'md',
    'variant' => 'horizontal',
    'id' => null,
    'wrapperClass' => '',
    'preline' => null,
    'idExpression' => null,
    'invalid' => null,
    'describedBy' => null,
    'fullWidth' => false,
])

@php
    $inputId = $id ?? $name;
    $initial = $name !== null ? old($name, $value ?? $min) : ($value ?? $min);
    $fieldError = $error ?? (
        $name !== null && isset($errors) && $errors->has($name) ? $errors->first($name) : null
    );
    $staticDescribedBy = $fieldError !== null && $inputId !== null
        ? $inputId.'-error'
        : ($hint !== null && $inputId !== null ? $inputId.'-hint' : '');
    $variant = in_array($variant, ['default', 'horizontal', 'compact'], true) ? $variant : 'horizontal';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $sizeClasses = match ($size) {
        'sm' => ['height' => 'h-8', 'text' => 'text-xs', 'button' => 'size-6', 'attached' => 'w-7'],
        'lg' => ['height' => 'h-12', 'text' => 'text-base', 'button' => 'size-9', 'attached' => 'w-11'],
        default => ['height' => 'h-10', 'text' => 'text-sm', 'button' => 'size-7', 'attached' => 'w-9'],
    };
    $config = json_encode(array_filter([
        'min' => (int) $min,
        'max' => $max !== null ? (int) $max : null,
        'step' => (int) $step,
    ], static fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $height = $sizeClasses['height'].' '.$sizeClasses['text'];
    $textSize = $sizeClasses['text'];
    $attachedButtonWidth = $sizeClasses['attached'];
    $squareButtonSize = $sizeClasses['button'];
    $wrapperDisplay = $fullWidth ? 'flex w-full' : 'inline-flex';
    $inputWidth = $fullWidth ? 'w-full flex-1 min-w-0' : ($variant === 'compact' ? 'w-10' : 'w-20');
    $stateClasses = $fieldError !== null
        ? 'border-red-400 focus-within:border-red-500 focus-within:ring-red-500/25'
        : 'border-slate-300 focus-within:border-emerald-600 focus-within:ring-emerald-600/25';
    $wrapperClasses = match ($variant) {
        'default' => $wrapperDisplay.' '.$height.' items-center gap-2 rounded-lg border bg-white pl-3 pr-2 shadow-sm focus-within:ring-2 '.$stateClasses,
        'compact' => $wrapperDisplay.' '.$height.' items-center gap-1.5 rounded-lg border bg-white px-2 shadow-sm focus-within:ring-2 '.$stateClasses,
        default => $wrapperDisplay.' '.$height.' items-stretch overflow-hidden rounded-lg border bg-white shadow-sm focus-within:ring-2 '.$stateClasses,
    };
    $inputClasses = match ($variant) {
        'default' => $textSize.' '.$inputWidth.' border-0 bg-transparent p-0 text-left tabular-nums text-slate-900 focus:ring-0 disabled:cursor-not-allowed disabled:bg-transparent disabled:text-slate-500',
        'compact' => $textSize.' '.$inputWidth.' border-0 bg-transparent p-0 text-center tabular-nums text-slate-900 focus:ring-0 disabled:cursor-not-allowed disabled:bg-transparent disabled:text-slate-500',
        default => 'h-full '.$inputWidth.' border-0 bg-transparent px-2 text-center tabular-nums text-slate-900 focus:ring-0 disabled:cursor-not-allowed disabled:bg-transparent disabled:text-slate-500',
    };
    $attachedDecrementClasses = $attachedButtonWidth.' h-full flex shrink-0 items-center justify-center border-r border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 disabled:cursor-not-allowed disabled:opacity-40';
    $attachedIncrementClasses = $attachedButtonWidth.' h-full flex shrink-0 items-center justify-center text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 disabled:cursor-not-allowed disabled:opacity-40';
    $squareButtonClasses = $squareButtonSize.' inline-flex shrink-0 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:bg-slate-100 hover:text-slate-800 disabled:cursor-not-allowed disabled:opacity-40';
    $defaultButtonGap = $size === 'sm' ? 'gap-1' : 'gap-1.5';
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label @if ($inputId !== null) for="{{ $inputId }}" @endif class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </label>
    @endif

    <div
        {{ $attributes->merge(['class' => $wrapperClasses]) }}
        @if ($preline === null) data-hs-input-number='{{ $config }}' @endif
        @if ($preline !== null) x-preline:input-number="{{ $preline }}" @endif
    >
        @if ($variant === 'compact')
            <button
                type="button"
                tabindex="-1"
                data-hs-input-number-decrement
                aria-label="{{ __('components.input.decrement') }}"
                class="{{ $squareButtonClasses }}"
                @disabled($disabled)
            >
                <x-icon name="minus" class="size-3.5" />
            </button>
        @endif

        <input
            @if ($name !== null) name="{{ $name }}" @endif
            @if ($inputId !== null) id="{{ $inputId }}" @endif
            type="text"
            inputmode="numeric"
            aria-roledescription="Number field"
            data-hs-input-number-input
            value="{{ $initial }}"
            @if ($idExpression !== null) x-bind:id="{{ $idExpression }}" @endif
            @if ($invalid !== null) x-bind:aria-invalid="{{ $invalid }}" @endif
            @if ($describedBy !== null) x-bind:aria-describedby="{{ $describedBy }}" @endif
            @if ($disabled) disabled @endif
            @if ($required) required @endif
            @if ($staticDescribedBy !== '') aria-describedby="{{ $staticDescribedBy }}" @endif
            @if ($fieldError !== null) aria-invalid="true" @endif
            class="{{ $inputClasses }}"
        >

        @if ($variant === 'compact')
            <button
                type="button"
                tabindex="-1"
                data-hs-input-number-increment
                aria-label="{{ __('components.input.increment') }}"
                class="{{ $squareButtonClasses }}"
                @disabled($disabled)
            >
                <x-icon name="plus" class="size-3.5" />
            </button>
        @elseif ($variant === 'horizontal')
            <div class="flex shrink-0 border-l border-slate-200">
                <button
                    type="button"
                    tabindex="-1"
                    data-hs-input-number-decrement
                    aria-label="{{ __('components.input.decrement') }}"
                    class="{{ $attachedDecrementClasses }}"
                    @disabled($disabled)
                >
                    <x-icon name="minus" class="size-3.5" />
                </button>
                <button
                    type="button"
                    tabindex="-1"
                    data-hs-input-number-increment
                    aria-label="{{ __('components.input.increment') }}"
                    class="{{ $attachedIncrementClasses }}"
                    @disabled($disabled)
                >
                    <x-icon name="plus" class="size-3.5" />
                </button>
            </div>
        @else
            <div class="flex shrink-0 items-center {{ $defaultButtonGap }}">
                <button
                    type="button"
                    tabindex="-1"
                    data-hs-input-number-decrement
                    aria-label="{{ __('components.input.decrement') }}"
                    class="{{ $squareButtonClasses }}"
                    @disabled($disabled)
                >
                    <x-icon name="minus" class="size-3.5" />
                </button>
                <button
                    type="button"
                    tabindex="-1"
                    data-hs-input-number-increment
                    aria-label="{{ __('components.input.increment') }}"
                    class="{{ $squareButtonClasses }}"
                    @disabled($disabled)
                >
                    <x-icon name="plus" class="size-3.5" />
                </button>
            </div>
        @endif
    </div>

    @if ($fieldError !== null)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint !== null)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
