@props([
    'name',
    'label' => null,
    'description' => null,
    'checked' => false,
    'value' => '1',
    'hiddenValue' => '0',
    'error' => null,
    'hint' => null,
    'disabled' => false,
    'id' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $inputId.'-error' : ($hint ? $inputId.'-hint' : '');
    $isChecked = (bool) old($name, $checked);
@endphp

<div class="{{ $wrapperClass }}">
    <label class="inline-flex cursor-pointer items-start gap-3">
        @if ($hiddenValue !== null)
            <input type="hidden" name="{{ $name }}" value="{{ $hiddenValue }}">
        @endif

        <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0">
            <input
                id="{{ $inputId }}"
                type="checkbox"
                role="switch"
                name="{{ $name }}"
                value="{{ $value }}"
                @checked($isChecked)
                @if ($disabled) disabled @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($fieldError) aria-invalid="true" @endif
                {{ $attributes->merge(['class' => 'peer sr-only']) }}
            >
            <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600 peer-focus-visible:ring-offset-2 peer-disabled:cursor-not-allowed peer-disabled:opacity-50 motion-safe:duration-200"></span>
            <span class="pointer-events-none absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5 peer-disabled:opacity-60 motion-safe:duration-200"></span>
        </span>

        <span class="min-w-0">
            @if ($label)
                <span class="block text-sm font-medium text-slate-800">{{ $label }}</span>
            @endif
            @if ($description)
                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $description }}</span>
            @endif
        </span>
    </label>

    @if ($fieldError)
        <p id="{{ $inputId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $inputId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
