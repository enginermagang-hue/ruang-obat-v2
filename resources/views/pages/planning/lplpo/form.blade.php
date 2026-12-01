@extends('layouts.app')

@section('title', __('planning.lplpo.form.title'))

@section('content')
    @php
        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $periodTypeOptions = [
            ['value' => 'MONTHLY', 'label' => __('planning.lplpo.form.period_monthly')],
            ['value' => 'QUARTERLY', 'label' => __('planning.lplpo.form.period_quarterly')],
        ];

        $config = [
            'endpoint' => '/api/v1/lplpo-reports',
            'baseUrl' => url('/lplpo'),
            'period' => $today.'-01',
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
            ])->values()->all(),
            'facilityId' => $facilities->count() === 1 ? (int) $facilities->first()->getKey() : '',
        ];

        $inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    @endphp

    <div x-data="lplpoForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.lplpo.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.lplpo.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('planning.lplpo.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('planning.lplpo.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.lplpo.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.lplpo.form.document_description') }}</p>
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

                    <x-inputs.date
                        name="period_month"
                        label="{{ __('planning.fields.period') }}"
                        x-ref="periodInput"
                        x-on:change="period = $event.target.value"
                        x-on:input="period = $event.target.value"
                        :value="$today.'-01'"
                    />

                    <x-inputs.select
                        name="period_type"
                        label="{{ __('planning.fields.period_type') }}"
                        x-ref="periodTypeSelect"
                        x-model="periodType"
                        :selected="'MONTHLY'"
                        :options="$periodTypeOptions"
                        :search="false"
                    />
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.lplpo.form.factors_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.lplpo.form.factors_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <label for="buffer-pct" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.buffer_pct') }}</label>
                        <input
                            id="buffer-pct"
                            type="number"
                            min="0"
                            max="100"
                            step="1"
                            x-model.number="bufferPct"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div>
                        <label for="lead-time" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.lead_time') }}</label>
                        <input
                            id="lead-time"
                            type="number"
                            min="0"
                            max="12"
                            step="1"
                            x-model.number="leadTime"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div>
                        <label for="interval" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.interval') }}</label>
                        <input
                            id="interval"
                            type="number"
                            min="1"
                            max="3"
                            step="1"
                            x-model.number="interval"
                            class="{{ $inputClass }}"
                        >
                    </div>
                </div>
            </div>

            <p class="flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-blue-500" />
                {{ __('planning.lplpo.form.note') }}
            </p>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('planning.lplpo.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('planning.lplpo.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('planning.lplpo.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
