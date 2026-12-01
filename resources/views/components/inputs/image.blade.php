@props([
    'url' => null,
    'currentUrl' => null,
    'accept' => 'image/*',
    'maxSizeMb' => 2,
    'autoUpload' => false,
    'label' => null,
    'hint' => null,
    'error' => null,
    'disabled' => false,
    'id' => null,
])

@php
    $fieldId = $id ?? 'avatar-'.Str::random(8);
    $fieldError = $error ?? ($errors->has('avatar') ? $errors->first('avatar') : null);
    $config = json_encode([
        'url' => $url ?? '#',
        'autoProcessQueue' => (bool) $autoUpload,
        'acceptedFiles' => $accept,
        'maxFiles' => 1,
        'maxFilesize' => (float) $maxSizeMb,
        'singleton' => true,
    ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
@endphp

<div {{ $attributes->merge(['class' => '']) }}>
    @if ($label)
        <p class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</p>
    @endif

    <div data-hs-file-upload='{{ $config }}' @class(['pointer-events-none opacity-60' => $disabled])>
        <template data-hs-file-upload-preview>
            <div class="size-20">
                <img class="size-full rounded-full object-cover ring-2 ring-white" src="data:," alt="{{ __('components.input.preview_photo') }}" data-dz-thumbnail>
            </div>
        </template>

        <div class="flex flex-wrap items-center gap-3 sm:gap-5">
            <div class="group" data-hs-file-upload-previews data-hs-file-upload-pseudo-trigger>
                <span class="group-has-[div]:hidden flex size-20 shrink-0 cursor-pointer items-center justify-center rounded-full border-2 border-dotted border-slate-300 bg-slate-50 text-slate-400 transition hover:bg-slate-100">
                    @if ($currentUrl !== null)
                        <img src="{{ $currentUrl }}" alt="{{ __('components.input.current_photo') }}" class="size-full rounded-full object-cover">
                    @else
                        <x-icon name="user" class="size-8" />
                    @endif
                </span>
            </div>

            <div class="grow">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="{{ $fieldId }}-trigger" class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800" data-hs-file-upload-trigger>
                        <x-icon name="inbox" class="size-4" />
                        {{ __('components.input.upload_photo') }}
                    </button>
                    <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-red-600 shadow-sm transition hover:bg-red-50" data-hs-file-upload-clear>
                        {{ __('components.input.remove') }}
                    </button>
                </div>
                <p class="mt-1.5 text-[11px] text-slate-400">{{ __('components.input.photo_hint', ['size' => $maxSizeMb]) }}</p>
            </div>
        </div>
    </div>

    @if ($fieldError)
        <p class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
