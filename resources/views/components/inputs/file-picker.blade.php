@props([
    'url' => null,
    'accept' => null,
    'maxSizeMb' => 2,
    'autoUpload' => false,
    'label' => null,
    'hint' => null,
    'error' => null,
    'disabled' => false,
    'size' => 'md',
    'id' => null,
])

@php
    $fieldId = $id ?? 'file-picker-'.Str::random(8);
    $fieldError = $error ?? ($errors->has('file_picker') ? $errors->first('file_picker') : null);
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $controlSizeClasses = match ($size) {
        'sm' => 'h-8 text-xs',
        'lg' => 'h-12 text-base',
        default => 'h-10 text-sm',
    };
    $config = json_encode([
        'url' => $url ?? '#',
        'autoProcessQueue' => (bool) $autoUpload,
        'maxFiles' => 1,
        'acceptedFiles' => $accept,
        'maxFilesize' => (float) $maxSizeMb,
        'singleton' => true,
    ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
@endphp

<div {{ $attributes->merge(['class' => '']) }}>
    @if ($label)
        <label for="{{ $fieldId }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <div data-hs-file-upload='{{ $config }}' @class(['pointer-events-none opacity-60' => $disabled])>
        <template data-hs-file-upload-preview>
            <div class="flex w-full items-center gap-1">
                <span class="grow-0 overflow-hidden truncate" data-hs-file-upload-file-name></span>
                <span class="grow-0">.</span>
                <span class="grow-0" data-hs-file-upload-file-ext></span>
            </div>
        </template>

        <div class="relative flex w-full overflow-hidden rounded-lg border border-slate-300 bg-white text-slate-700 shadow-sm focus-within:border-emerald-600 focus-within:ring-2 focus-within:ring-emerald-600/25 {{ $controlSizeClasses }}">
            <span class="flex h-full items-center whitespace-nowrap bg-slate-50 px-4 font-medium text-slate-700">{{ __('components.input.file_pick') }}</span>
            <span id="{{ $fieldId }}" class="group flex h-full grow items-center overflow-hidden px-4 text-slate-500" data-hs-file-upload-previews>
                <span class="group-has-[div]:hidden">{{ __('components.input.no_file') }}</span>
            </span>
            <span id="{{ $fieldId }}-trigger" class="absolute inset-0 size-full cursor-pointer" data-hs-file-upload-trigger></span>
        </div>
    </div>

    @if ($fieldError)
        <p class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
