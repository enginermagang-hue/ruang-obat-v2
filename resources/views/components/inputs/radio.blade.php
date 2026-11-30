@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'disabled' => false,
    'inline' => false,
    'id' => null,
    'wrapperClass' => '',
])

@php
    $groupId = $id ?? $name;
    $fieldError = $error ?? ($errors->has($name) ? $errors->first($name) : null);
    $describedBy = $fieldError ? $groupId.'-error' : ($hint ? $groupId.'-hint' : '');
    $current = (string) old($name, $selected ?? '');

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
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <p class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required) <span class="text-red-500" aria-hidden="true">*</span> @endif
        </p>
    @endif

    <div
        role="radiogroup"
        @if ($label) aria-label="{{ $label }}" @endif
        @class([
            'gap-2',
            'flex flex-wrap items-center' => $inline,
            'space-y-2' => ! $inline,
        ])
    >
        @foreach ($normalized as $index => $option)
            <label
                class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm transition hover:border-slate-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/60 focus-within:ring-2 focus-within:ring-emerald-600/25 motion-safe:duration-150"
            >
                <input
                    id="{{ $groupId }}-{{ $index }}"
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $option['value'] }}"
                    @checked($current === $option['value'])
                    @if ($disabled) disabled @endif
                    @if ($required) required @endif
                    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @if ($fieldError) aria-invalid="true" @endif
                    class="mt-0.5 size-4 border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-600/30 disabled:cursor-not-allowed disabled:opacity-60"
                >
                <span class="min-w-0">
                    <span class="block font-medium text-slate-800">{{ $option['label'] }}</span>
                    @if ($option['description'] !== null)
                        <span class="mt-0.5 block text-xs text-slate-500">{{ $option['description'] }}</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>

    @if ($fieldError)
        <p id="{{ $groupId }}-error" class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p id="{{ $groupId }}-hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
