@props([
    'id' => null,
    'title' => __('components.form.title'),
    'editTitle' => null,
    'description' => null,
    'endpoint',
    'method' => 'post',
    'editMethod' => 'put',
    'trigger' => __('components.form.trigger'),
    'triggerVariant' => 'primary',
    'showTrigger' => true,
    'submitLabel' => __('components.form.submit'),
    'cancelLabel' => __('components.form.cancel'),
    'successMessage' => __('components.form.success'),
    'endpointTemplate' => null,
    'rowKey' => 'id',
    'maxWidth' => 'max-w-lg',
])

@php
    $formId = $id ?? 'form-async-'.Str::random(8);
    $config = [
        'id' => $formId,
        'title' => $title,
        'editTitle' => $editTitle ?? __('components.form.edit_title'),
        'endpoint' => $endpoint,
        'endpointTemplate' => $endpointTemplate,
        'rowKey' => $rowKey,
        'method' => $method,
        'editMethod' => $editMethod,
        'successMessage' => $successMessage,
    ];
@endphp

<div id="{{ $formId }}-root" x-data="formAsync({{ Js::from($config) }})">
    @if ($showTrigger && $trigger !== null)
        <x-button :variant="$triggerVariant" x-on:click="open()">
            <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
            {{ $trigger }}
        </x-button>
    @endif

    <div
        id="{{ $formId }}"
        class="hs-overlay hidden fixed inset-0 z-[95] overflow-y-auto"
        role="dialog"
        tabindex="-1"
        aria-labelledby="{{ $formId }}-label"
    >
        <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-center justify-center p-4 opacity-0 transition-all">
            <div class="pointer-events-auto w-full {{ $maxWidth }} rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 id="{{ $formId }}-label" class="text-base font-semibold text-slate-900" x-text="title">{{ $title }}</h2>
                        @if ($description)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        x-on:click="close()"
                        class="-m-1 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="{{ __('components.form.close') }}"
                    >
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <form x-ref="form" x-on:submit.prevent="submit" novalidate>
                    @csrf

                    @if (! in_array(strtolower((string) $method), ['post', 'get'], true))
                        @method($method)
                    @endif

                    <div class="space-y-4 p-5">
                        {{ $slot }}
                    </div>

                    <div x-show="message" x-cloak class="mx-5 mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                        <span x-text="message"></span>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                        <x-button type="button" variant="secondary" x-on:click="close()">{{ $cancelLabel }}</x-button>

                        <button
                            type="submit"
                            x-bind:disabled="loading"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:duration-150"
                        >
                            <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/>
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                            <span x-text="loading ? {{ Js::from(__('components.form.saving')) }} : {{ Js::from($submitLabel) }}"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
