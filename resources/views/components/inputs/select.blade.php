@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih…',
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'search' => null,
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $current = (string) old($name, $selected ?? '');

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
        'flex w-full flex-row-reverse items-center justify-between gap-2 rounded-lg border bg-white px-3 py-2.5 text-left text-sm text-slate-900 shadow-sm',
        'focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
        $stateClasses,
        $disabled ? 'cursor-not-allowed opacity-60' : '',
    ]);

    $toggleAria = $label !== null ? ' aria-label="'.e($label).'"' : '';
    if ($required) {
        $toggleAria .= ' aria-required="true"';
    }

    $toggleTag = '<button type="button"'.$toggleAria.' class="'.$toggleClasses.'">'
        .'<span data-title class="truncate"></span>'
        .'<svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m19.5 8.25-7.5 7.5-7.5-7.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'
        .'</button>';

    $config = json_encode([
        'placeholder' => $placeholder,
        'hasSearch' => $hasSearch,
        'toggleTag' => $toggleTag,
        'dropdownScope' => 'window',
        'dropdownAutoPlacement' => true,
        'dropdownClasses' => 'z-[110] max-h-72 w-full overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
        'optionClasses' => 'flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 hs-selected:bg-emerald-50 hs-selected:text-emerald-800',
        'searchWrapperClasses' => 'sticky top-0 bg-white p-2',
        'searchClasses' => 'block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600/25',
        'searchPlaceholder' => 'Cari…',
        'searchNoResultText' => 'Tidak ada hasil',
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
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

    <select
        id="{{ $inputId }}"
        name="{{ $name }}"
        data-hs-select='{{ $config }}'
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
