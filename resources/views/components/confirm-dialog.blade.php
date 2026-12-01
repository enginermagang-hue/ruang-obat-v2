@props([
    'id' => 'confirm-dialog',
    'title' => __('components.confirm_dialog.title'),
    'confirmLabel' => __('components.confirm_dialog.confirm'),
    'cancelLabel' => __('components.confirm_dialog.cancel'),
])

@php
    $dialogId = $id;
    $config = [
        'id' => $dialogId,
        'title' => $title,
        'confirmLabel' => $confirmLabel,
        'cancelLabel' => $cancelLabel,
    ];
@endphp

{{--
    Dialog konfirmasi reusable. Komponen tidak tahu HTTP atau tabel: pemanggil
    mengirim `task` (async function) lewat `ask()`. Lihat data-table.js.

    Pemakaian dari Alpine:
    window.Alpine.$data(document.getElementById('confirm-dialog')).ask({
        title, message, confirmLabel, task,
    });
--}}
<div
    id="{{ $dialogId }}"
    x-data="confirmDialog({{ Js::from($config) }})"
    x-on:keydown.escape.window="opened && close()"
>
    <div
        id="{{ $dialogId }}-overlay"
        class="hs-overlay hidden fixed inset-0 z-[120] overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $dialogId }}-label"
        aria-describedby="{{ $dialogId }}-message"
        tabindex="-1"
    >
        <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-center justify-center p-4 opacity-0 transition-all">
            <div class="pointer-events-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-start gap-3 p-5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <x-icon name="alert" class="size-5" />
                    </span>

                    <div class="min-w-0 pr-6">
                        <h2 id="{{ $dialogId }}-label" class="text-base font-semibold text-slate-900" x-text="title"></h2>
                        <p id="{{ $dialogId }}-message" class="mt-1 text-sm text-slate-600" x-text="message"></p>
                    </div>

                    <button
                        type="button"
                        x-on:click="close()"
                        class="-m-1 ml-auto inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
                        aria-label="{{ __('components.confirm_dialog.close') }}"
                    >
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>

                <div x-show="error" x-cloak class="mx-5 mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                    <span x-text="error"></span>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                    <x-button x-ref="cancel" type="button" variant="secondary" x-on:click="close()" x-bind:disabled="busy">
                        {{ $cancelLabel }}
                    </x-button>

                    <button
                        type="button"
                        x-on:click="accept()"
                        x-bind:disabled="busy"
                        x-bind:aria-busy="busy ? 'true' : null"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:duration-150"
                    >
                        <svg x-show="busy" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                        <span x-text="confirmLabel"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
