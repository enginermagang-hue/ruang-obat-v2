@extends('layouts.app')

@section('title', __('administration.audit.show.title', ['id' => $log->getKey()]))

@section('content')
    @php
        $empty = __('administration.audit.show.empty_value');

        $meta = [
            __('administration.audit.show.meta.time') => $log->created_at?->translatedFormat('j M Y H:i:s') ?? $empty,
            __('administration.audit.show.meta.user') => $log->user?->name ?? $empty,
            __('administration.audit.show.meta.facility') => $log->facility?->name ?? $empty,
            __('administration.audit.show.meta.ip') => $log->ip_address,
            __('administration.audit.show.meta.agent') => $log->user_agent ?? $empty,
            __('administration.audit.show.meta.subject') => $log->subject_type === null
                ? $empty
                : $log->subject_type.'#'.$log->subject_id,
            __('administration.audit.show.meta.doc_ref') => $log->doc_ref ?? $empty,
        ];

        $pretty = function (?array $payload): string {
            if ($payload === null || $payload === []) {
                return '';
            }

            return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        };
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('administration.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('administration.audit.show.heading') }}</h1>
            </div>
            <x-button size="sm" variant="secondary" :href="route('administration.audit.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('administration.audit.show.back') }}
            </x-button>
        </div>

        <x-doc-header
            title="{{ __('administration.audit.index.columns.event') }}"
            :number="$log->event"
            :date="$log->created_at"
            :facility="$log->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('administration.audit.show.before_title') }}</h2>
                </div>
                <div class="p-5">
                    @if ($pretty($log->before_json) === '')
                        <p class="text-sm text-slate-500">{{ __('administration.audit.show.no_payload') }}</p>
                    @else
                        <pre class="max-h-96 overflow-auto rounded-lg bg-slate-900 p-4 text-xs leading-relaxed text-slate-100">{{ $pretty($log->before_json) }}</pre>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('administration.audit.show.after_title') }}</h2>
                </div>
                <div class="p-5">
                    @if ($pretty($log->after_json) === '')
                        <p class="text-sm text-slate-500">{{ __('administration.audit.show.no_payload') }}</p>
                    @else
                        <pre class="max-h-96 overflow-auto rounded-lg bg-slate-900 p-4 text-xs leading-relaxed text-slate-100">{{ $pretty($log->after_json) }}</pre>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
