@extends('layouts.app')

@section('title', __('planning.forecast.form.title'))

@section('content')
    @php
        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $config = [
            'endpoint' => '/api/v1/forecast-models',
            'baseUrl' => url('/prediksi'),
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
            ])->values()->all(),
            'facilityId' => $facilities->count() === 1 ? (int) $facilities->first()->getKey() : '',
        ];

        $inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    @endphp

    <div x-data="forecastForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.forecast.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.forecast.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('planning.forecast.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('planning.forecast.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.forecast.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.forecast.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('planning.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <x-inputs.select
                        name="drug_id"
                        label="{{ __('planning.fields.drug') }}"
                        x-ref="drugSelect"
                        x-model="drugId"
                        :options="$drugOptions"
                        :search="true"
                        placeholder="{{ __('planning.rko.form.drug_placeholder') }}"
                    />
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <p class="flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                        <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-blue-500" />
                        {{ __('planning.forecast.form.history_note') }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.forecast.form.advanced_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.forecast.form.advanced_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="hidden-units" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.hidden_units') }}</label>
                        <input id="hidden-units" type="number" min="1" max="64" step="1" x-model.number="hiddenUnits" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="learning-rate" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.learning_rate') }}</label>
                        <input id="learning-rate" type="number" min="0.0001" max="1" step="0.01" x-model.number="learningRate" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="max-epochs" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.max_epochs') }}</label>
                        <input id="max-epochs" type="number" min="10" max="5000" step="10" x-model.number="maxEpochs" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="split-ratio" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.split_ratio') }}</label>
                        <input id="split-ratio" type="number" min="0.1" max="0.95" step="0.05" x-model.number="splitRatio" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="random-seed" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.random_seed') }}</label>
                        <input id="random-seed" type="number" min="0" step="1" x-model="randomSeed" class="{{ $inputClass }}">
                    </div>
                </div>
            </div>

            <p class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                {{ __('planning.forecast.form.queue_note') }}
            </p>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('planning.forecast.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('planning.forecast.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('planning.forecast.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
