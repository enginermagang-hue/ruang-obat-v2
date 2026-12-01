@props([
    'url' => null,
    'multiple' => false,
    'accept' => null,
    'maxSizeMb' => 2,
    'maxFiles' => null,
    'autoUpload' => false,
    'label' => null,
    'hint' => null,
    'error' => null,
    'disabled' => false,
    'id' => null,
])

@php
    $uploadId = $id ?? 'file-upload-'.Str::random(8);
    $fieldError = $error ?? ($errors->has('file_upload') ? $errors->first('file_upload') : null);
    $config = json_encode(array_filter([
        'url' => $url ?? '#',
        'autoProcessQueue' => (bool) $autoUpload,
        'maxFiles' => $multiple ? (int) ($maxFiles ?? 10) : 1,
        'acceptedFiles' => $accept,
        'maxFilesize' => (float) $maxSizeMb,
        'singleton' => ! $multiple,
    ], static fn ($value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
@endphp

<div {{ $attributes->merge(['class' => '']) }}>
    @if ($label)
        <p class="mb-1.5 block text-sm font-medium text-slate-700">
            {{ $label }}
            @if (! $multiple) <span class="text-[11px] font-normal text-slate-400">{{ __('components.input.single_file') }}</span> @endif
        </p>
    @endif

    <div data-hs-file-upload='{{ $config }}' @class(['pointer-events-none opacity-60' => $disabled])>
        <template data-hs-file-upload-preview>
            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-400" data-hs-file-upload-file-icon>
                            <x-icon name="document" class="size-5" />
                            <img class="hidden size-8 rounded object-cover" src="data:," alt="" data-dz-thumbnail>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-800">
                                <span class="inline-block max-w-64 truncate align-bottom" data-hs-file-upload-file-name></span>.<span data-hs-file-upload-file-ext></span>
                            </p>
                            <p class="text-xs text-slate-500" data-hs-file-upload-file-size></p>
                        </div>
                    </div>

                    <button type="button" class="rounded-md p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" data-hs-file-upload-remove aria-label="{{ __('components.input.remove_file') }}">
                        <x-icon name="close" class="size-4" />
                    </button>
                </div>

                @if ($autoUpload)
                    <div class="flex items-center gap-3 whitespace-nowrap">
                        <div class="flex h-2 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" data-hs-file-upload-progress-bar>
                            <div class="flex flex-col justify-center overflow-hidden rounded-full bg-emerald-600 text-center text-xs text-white transition-all duration-500 hs-file-upload-complete:bg-emerald-500" style="width: 0" data-hs-file-upload-progress-bar-pane></div>
                        </div>
                        <div class="w-10 text-right">
                            <span class="text-xs text-slate-500"><span data-hs-file-upload-progress-bar-value>0</span>%</span>
                        </div>
                    </div>
                @endif
            </div>
        </template>

        <div
            id="{{ $uploadId }}"
            class="cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-8 text-center transition hover:border-emerald-400 hover:bg-emerald-50/40"
            data-hs-file-upload-trigger
        >
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-white text-slate-400 shadow-sm">
                <x-icon name="inbox" class="size-6" />
            </span>
            <p class="mt-3 text-sm text-slate-600">
                {{ __('components.input.drop_or_choose') }} <span class="font-semibold text-emerald-700">{{ __('components.input.choose_file') }}</span>
            </p>
            <p class="mt-1 text-xs text-slate-400">
                {{ __('components.input.max_size', ['size' => $maxSizeMb]) }}{{ $accept !== null ? ' · '.$accept : '' }}{{ $multiple ? ' · '.__('components.input.multiple') : '' }}
            </p>
        </div>

        <div class="mt-3 space-y-2 empty:mt-0" data-hs-file-upload-previews></div>
    </div>

    @if ($fieldError)
        <p class="mt-1.5 text-sm text-red-600">{{ $fieldError }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif
</div>
