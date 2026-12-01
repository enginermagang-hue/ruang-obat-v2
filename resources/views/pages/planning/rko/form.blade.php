@extends('layouts.app')

@section('title', __('planning.rko.form.title'))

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

        $modeOptions = [
            ['value' => 'auto', 'label' => __('planning.fields.auto')],
            ['value' => 'manual', 'label' => __('planning.fields.manual')],
        ];

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('planning.rko.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('planning.rko.form.drug_placeholder'), 'col' => 'lg:col-span-4'],
            ['key' => 'avg_usage_12m', 'label' => __('planning.rko.form.columns.avg_usage'), 'type' => 'number', 'min' => 0, 'step' => 1, 'default' => 0, 'col' => 'lg:col-span-2'],
            ['key' => 'stock_end_base', 'label' => __('planning.rko.form.columns.stock_end'), 'type' => 'number', 'min' => 0, 'step' => 1, 'default' => 0, 'col' => 'lg:col-span-2'],
            ['key' => 'need_base', 'label' => __('planning.rko.form.columns.need'), 'type' => 'computed', 'product' => ['need_base'], 'format' => 'qty', 'align' => 'right', 'col' => 'lg:col-span-2'],
            ['key' => 'justification', 'label' => __('planning.rko.form.columns.justification'), 'type' => 'text', 'col' => 'lg:col-span-2'],
        ];

        $config = [
            'endpoint' => '/api/v1/rkos',
            'baseUrl' => url('/rko'),
            'year' => $year,
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
            ])->values()->all(),
            'facilityId' => $facilities->count() === 1 ? (int) $facilities->first()->getKey() : '',
        ];

        $inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25';
    @endphp

    <div x-data="rkoForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.rko.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.rko.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('planning.rko.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('planning.rko.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.rko.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.rko.form.document_description') }}</p>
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

                    <div>
                        <label for="rko-year" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.year') }}</label>
                        <input
                            id="rko-year"
                            type="number"
                            min="2000"
                            max="2100"
                            step="1"
                            x-model.number="year"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <x-inputs.select
                        name="mode"
                        label="{{ __('planning.fields.source_mode') }}"
                        x-ref="modeSelect"
                        x-model="mode"
                        :selected="'auto'"
                        :options="$modeOptions"
                        :search="false"
                    />
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <p class="text-xs text-slate-500">{{ __('planning.rko.form.mode_description') }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.rko.form.factors_title') }}</h2>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <label for="rko-buffer" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.buffer_pct') }}</label>
                        <input id="rko-buffer" type="number" min="0" max="100" step="1" x-model.number="bufferPct" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="rko-lead" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.lead_time') }}</label>
                        <input id="rko-lead" type="number" min="0" max="12" step="1" x-model.number="leadTime" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="rko-interval" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('planning.fields.interval') }}</label>
                        <input id="rko-interval" type="number" min="1" max="3" step="1" x-model.number="interval" class="{{ $inputClass }}">
                    </div>
                </div>
            </div>

            <div x-show="manual" x-cloak class="space-y-4">
                <x-line-items
                    title="{{ __('planning.rko.form.items_title') }}"
                    description="{{ __('planning.rko.form.items_description') }}"
                    add-label="{{ __('planning.rko.form.items_add') }}"
                    :columns="$itemColumns"
                    :initial="[]"
                    error-prefix="lines"
                    x-ref="lineItems"
                    x-on:line-items-change="onItemsChanged($event)"
                />

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('planning.rko.form.summary_total') }}</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900" x-text="totalNeed"></p>
                    </div>
                    <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">{{ __('planning.rko.form.manual_note') }}</p>
                </div>
            </div>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('planning.rko.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('planning.rko.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('planning.rko.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
