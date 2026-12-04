@props([
    'name',
    'valueName' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => __('components.input.search_placeholder'),
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'size' => 'md',
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');

    $normalized = [];
    foreach ($options as $key => $option) {
        if (is_array($option)) {
            $normalized[] = [
                'value' => (string) ($option['value'] ?? $key),
                'label' => (string) ($option['label'] ?? ''),
                'description' => $option['description'] ?? null,
            ];
        } else {
            $normalized[] = ['value' => (string) $key, 'label' => (string) $option, 'description' => null];
        }
    }

    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $inputSizeClasses = match ($size) {
        'sm' => 'h-8 px-3 pr-8 text-xs',
        'lg' => 'h-12 px-4 pr-10 text-base',
        default => 'h-10 px-3 pr-9 text-sm',
    };
    $iconWidth = match ($size) {
        'sm' => 'w-8',
        'lg' => 'w-10',
        default => 'w-9',
    };
    $currentValue = (string) old($name, $selected ?? '');
    $selectedLabel = '';
    foreach ($normalized as $option) {
        if ($option['value'] === $currentValue) {
            $selectedLabel = $option['label'];
            break;
        }
    }

    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
@endphp

<div class="{{ $wrapperClass }}" x-data="combobox({ selected: {{ Js::from($currentValue) }}, selectedLabel: {{ Js::from($selectedLabel) }} })">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </label>
    @endif

    <div class="relative" data-hs-combo-box='{"minSearchLength":0}'>
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            role="combobox"
            aria-expanded="false"
            autocomplete="off"
            data-hs-combo-box-input
            value="{{ $currentValue !== '' ? $selectedLabel : '' }}"
            placeholder="{{ $placeholder }}"
            x-on:input="onInput($event)"
            @if ($disabled) disabled @endif
            @if ($required) required @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($fieldError) aria-invalid="true" @endif
            class="block w-full rounded-lg border bg-white {{ $inputSizeClasses }} text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500 {{ $stateClasses }}"
        >
        <span class="pointer-events-none absolute inset-y-0 right-0 flex {{ $iconWidth }} items-center justify-center text-slate-400">
            <x-icon name="search" :class="$size === 'sm' ? 'size-3.5' : 'size-4'" />
        </span>

        @if ($valueName !== null)
            <input type="hidden" name="{{ $valueName }}" x-bind:value="value">
        @endif

        <div class="absolute z-50 mt-1 hidden max-h-72 w-full overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg" style="display: none" data-hs-combo-box-output>
            @foreach ($normalized as $option)
                <div
                    class="flex cursor-pointer items-center justify-between gap-2 rounded-md px-3 py-2 text-sm text-slate-700 transition hover:bg-slate-100 focus:bg-slate-100 focus:outline-none"
                    tabindex="{{ $loop->index }}"
                    data-hs-combo-box-output-item
                    data-hs-combo-box-item-stored-data='@json(['value' => $option['value'], 'title' => $option['label']])'
                >
                    <span class="min-w-0">
                        <span class="block truncate" data-hs-combo-box-search-text="{{ mb_strtolower($option['label']) }}" data-hs-combo-box-value>{{ $option['label'] }}</span>
                        @if ($option['description'] !== null)
                            <span class="mt-0.5 block truncate text-[11px] text-slate-400">{{ $option['description'] }}</span>
                        @endif
                    </span>
                    <span class="hidden shrink-0 text-emerald-600 hs-combo-box-selected:block">
                        <x-icon name="check-circle" class="size-4" />
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
