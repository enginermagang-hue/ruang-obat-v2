@props([
    'name' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => __('components.input.select_placeholder'),
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'search' => null,
    'id' => null,
    'wrapperClass' => '',
    'ariaLabel' => null,
    'size' => 'md',
    'config' => [],
])

@php
    $inputId = $id ?? $name ?? 'select-'.Str::random(8);
    $fieldError = $error ?? (
        $name !== null && isset($errors) && $errors->has($name) ? $errors->first($name) : null
    );
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $current = $name !== null ? (string) old($name, $selected ?? '') : (string) ($selected ?? '');
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $toggleSizeClasses = match ($size) {
        'sm' => 'h-8 px-2.5 text-xs',
        'lg' => 'h-12 px-4 text-base',
        default => 'h-10 px-3 text-sm',
    };

    $normalized = [];
    foreach ($options as $key => $option) {
        if (is_array($option)) {
            $normalized[] = [
                'value' => (string) ($option['value'] ?? $key),
                'label' => (string) ($option['label'] ?? ''),
            ];
        } else {
            $normalized[] = ['value' => (string) $key, 'label' => (string) $option];
        }
    }

    $hasSearch = $search ?? count($normalized) >= 10;

    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
    $toggleClasses = implode(' ', [
        'flex w-full flex-row-reverse items-center justify-between gap-2 rounded-lg border bg-white text-left text-slate-900 shadow-sm',
        'focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $toggleSizeClasses,
        $stateClasses,
        $disabled ? 'cursor-not-allowed opacity-60' : '',
    ]);
    $labelClasses = 'mb-1.5 block text-sm font-medium text-slate-700';

    $toggleLabel = $label ?? $ariaLabel;
    $toggleAria = $toggleLabel !== null ? ' aria-label="'.e($toggleLabel).'"' : '';
    if ($required) {
        $toggleAria .= ' aria-required="true"';
    }

    $selectConfig = json_encode(preline_select_config(array_merge($config, [
        'placeholder' => $placeholder,
        'hasSearch' => $hasSearch,
        'toggleClasses' => $toggleClasses,
        'toggleAria' => $toggleAria,
    ])), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label for="{{ $inputId }}" class="{{ $labelClasses }}">
            {{ $label }}
            @if ($required)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $inputId }}"
        @if ($name !== null) name="{{ $name }}" @endif
        data-hs-select='{{ $selectConfig }}'
        @if ($disabled) disabled @endif
        @if ($required) required @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($fieldError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'hidden']) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($normalized as $option)
            <option value="{{ $option['value'] }}" @selected($current === $option['value'])>{{ $option['label'] }}</option>
        @endforeach
    </select>

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @else
        @if ($name !== null)
            <p
                id="{{ $inputId }}-error"
                x-show="typeof errors !== 'undefined' && errors[{{ Js::from($name) }}]"
                x-cloak
                x-text="typeof errors !== 'undefined' ? errors[{{ Js::from($name) }}]?.[0] : ''"
                class="mt-1.5 text-sm text-red-600"
            ></p>
        @endif
        @if ($hint)
            <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
        @endif
    @endif
</div>
