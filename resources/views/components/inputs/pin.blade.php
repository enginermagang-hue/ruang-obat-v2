@props([
    'name',
    'length' => 6,
    'value' => null,
    'label' => null,
    'masked' => false,
    'numeric' => true,
    'otp' => false,
    'error' => null,
    'hint' => null,
    'disabled' => false,
    'size' => 'md',
    'id' => null,
    'wrapperClass' => '',
])

@php
    $firstId = $id ?? $name.'-1';
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $firstId.'-error' : ($hint ? $firstId.'-hint' : '');
    $digits = preg_split('//u', (string) old($name, $value ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $pattern = $numeric ? '^[0-9]+$' : '^[a-zA-Z0-9]+$';
    $config = json_encode(['availableCharsRE' => $pattern], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $size = match ($size) {
        'sm', 'compact' => 'sm',
        'lg' => 'lg',
        default => 'md',
    };
    $boxSize = match ($size) {
        'sm' => 'size-8 text-sm',
        'lg' => 'size-12 text-xl',
        default => 'size-10 text-base',
    };
    $stateClasses = $fieldError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
        : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-600/25';
@endphp

<div class="{{ $wrapperClass }}" x-data="pinInput({ value: {{ Js::from((string) old($name, $value ?? '')) }} })">
    @if ($label)
        <p class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</p>
    @endif

    <div
        x-ref="group"
        data-hs-pin-input='{{ $config }}'
        x-on:input="sync()"
        class="flex flex-wrap gap-2"
    >
        @for ($index = 0; $index < (int) $length; $index++)
            <input
                id="{{ $index === 0 ? $firstId : $name.'-'.($index + 1) }}"
                type="{{ $masked ? 'password' : 'text' }}"
                inputmode="{{ $numeric ? 'numeric' : 'text' }}"
                maxlength="1"
                data-hs-pin-input-item
                value="{{ $digits[$index] ?? '' }}"
                @if ($otp) autocomplete="one-time-code" @endif
                @if ($disabled) disabled @endif
                @if ($index === 0 && $describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($index === 0 && $fieldError) aria-invalid="true" @endif
                class="{{ $boxSize }} rounded-lg border bg-white text-center font-semibold text-slate-900 shadow-sm focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500 {{ $stateClasses }}"
            >
        @endfor
    </div>

    <input type="hidden" name="{{ $name }}" x-bind:value="pin">

    @if ($fieldError)
        <p id="{{ $firstId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $firstId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
