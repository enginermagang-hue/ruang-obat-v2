@extends('layouts.app')

@section('title', __('planning.forecast.show.title', ['id' => $model->getKey()]))

@section('content')
    @php
        $empty = __('planning.forecast.show.empty_value');

        $config = [
            'showUrl' => url("/api/v1/forecast-models/{$model->getKey()}"),
            'predictUrl' => url("/api/v1/forecast-models/{$model->getKey()}/predict"),
            'retrainUrl' => url('/api/v1/forecast-models'),
            'facilityId' => (int) $model->facility_id,
            'drugId' => (int) $model->drug_id,
            'baseUrl' => url('/prediksi'),
            'status' => $model->status,
        ];

        $meta = [
            __('planning.forecast.show.meta.facility') => $model->facility?->name ?? $empty,
            __('planning.forecast.show.meta.window') => $model->dataset === null
                ? $empty
                : ($model->dataset->window_start?->translatedFormat('M Y').' — '.$model->dataset->window_end?->translatedFormat('M Y')),
            __('planning.forecast.show.meta.trained_at') => $model->trained_at?->translatedFormat('j M Y H:i') ?? $empty,
            __('planning.forecast.show.meta.trainer') => $model->trainer?->name ?? $empty,
        ];
    @endphp

    <div x-data="forecastDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.forecast.show.heading') }}</h1>
            </div>
            <x-button size="sm" variant="secondary" :href="route('planning.forecast.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('planning.forecast.show.back') }}
            </x-button>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <x-forecast-card :model="$model->toArray()" :runs="$model->runs->toArray()" />

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.forecast.show.logs_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.forecast.show.logs_description') }}</p>
                    </div>

                    @if ($model->trainLogs->isEmpty())
                        <p class="p-5 text-sm text-slate-500">{{ __('planning.forecast.show.logs_empty') }}</p>
                    @else
                        <div class="max-h-72 overflow-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-sm">
                                <thead class="sticky top-0 bg-slate-50/90">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.forecast.show.columns.epoch') }}</th>
                                        <th class="px-4 py-2 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.forecast.show.columns.mse') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($model->trainLogs as $log)
                                        <tr>
                                            <td class="px-4 py-2 tabular-nums text-slate-700">{{ $log->epoch }}</td>
                                            <td class="px-4 py-2 text-right tabular-nums text-slate-700">{{ number_format((float) $log->mse, 6, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.forecast.show.dataset_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.forecast.show.dataset_description') }}</p>

                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">{{ __('planning.forecast.show.meta.window') }}</dt>
                            <dd class="text-right text-slate-800">{{ $meta[__('planning.forecast.show.meta.window')] }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">{{ __('planning.forecast.show.meta.hash') }}</dt>
                            <dd class="max-w-40 truncate font-mono text-[11px] text-slate-600" title="{{ $model->dataset?->data_hash }}">
                                {{ $model->dataset?->data_hash !== null ? substr((string) $model->dataset->data_hash, 0, 16).'…' : $empty }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">{{ __('planning.forecast.show.meta.trained_at') }}</dt>
                            <dd class="text-right text-slate-800">{{ $meta[__('planning.forecast.show.meta.trained_at')] }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">{{ __('planning.forecast.show.meta.trainer') }}</dt>
                            <dd class="text-right text-slate-800">{{ $meta[__('planning.forecast.show.meta.trainer')] }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.forecast.show.actions_title') }}</h2>

                    @if ($canPredict)
                        <div class="mt-3 space-y-2">
                            <x-button x-on:click="predict()" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('planning.forecast.show.predicting') }}" class="w-full">
                                {{ __('planning.forecast.show.predict') }}
                            </x-button>
                            <p class="text-xs text-slate-500">{{ __('planning.forecast.show.ready_note') }}</p>
                        </div>
                    @endif

                    @if ($canRetrain)
                        <div class="mt-3 space-y-2">
                            <template x-if="!confirming">
                                <x-button variant="secondary" x-on:click="ask()" class="w-full">
                                    {{ __('planning.forecast.show.retrain') }}
                                </x-button>
                            </template>
                            <div x-show="confirming" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                <p class="text-xs font-medium text-amber-900">{{ __('planning.forecast.show.retrain_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button size="sm" x-on:click="retrain()" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('common.state.processing') }}" class="flex-1">
                                        {{ __('planning.forecast.show.retrain_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask()" class="flex-1">
                                        {{ __('planning.forecast.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canPredict && ! $canRetrain)
                        <p class="mt-3 text-xs text-slate-500">{{ __('planning.forecast.show.training_note') }}</p>
                    @endif

                    @if ($model->status === 'training')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('planning.forecast.show.training_note') }}
                        </p>
                    @elseif ($model->status === 'failed')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                            {{ __('planning.forecast.show.failed_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>
            </div>
        </div>
    </div>
@endsection
