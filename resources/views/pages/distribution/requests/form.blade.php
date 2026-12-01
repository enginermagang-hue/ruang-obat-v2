@extends('layouts.app')

@section('title', $stockRequest === null ? __('distribution.requests.form.title_create') : __('distribution.requests.form.title_edit'))

@section('content')
    @php
        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $fundSourceOptions = $fundSources->map(fn ($source): array => [
            'value' => (int) $source->getKey(),
            'label' => $source->code.' — '.$source->name,
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $requestTypeOptions = [
            ['value' => 'ROUTINE', 'label' => enum_label('request_type', 'ROUTINE')],
            ['value' => 'PROGRAM', 'label' => enum_label('request_type', 'PROGRAM')],
        ];

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('distribution.requests.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('distribution.requests.form.drug_placeholder'), 'col' => 'lg:col-span-6'],
            ['key' => 'qty_requested_base', 'label' => __('distribution.requests.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-3'],
            ['key' => 'notes', 'label' => __('distribution.requests.form.columns.notes'), 'type' => 'text', 'col' => 'lg:col-span-3'],
        ];

        $itemRows = $stockRequest === null
            ? []
            : $stockRequest->items->map(fn ($item): array => [
                'drug_id' => (int) $item->drug_id,
                'qty_requested_base' => (float) $item->qty_requested_base,
                'notes' => (string) ($item->notes ?? ''),
            ])->values()->all();

        $periodValue = $stockRequest?->period?->toDateString() ?? $today;

        $initialFacility = $stockRequest?->facility_id;
        if ($initialFacility === null && $facilities->count() === 1) {
            $initialFacility = (int) $facilities->first()->getKey();
        }

        $config = [
            'mode' => $stockRequest === null ? 'create' : 'edit',
            'endpoint' => $stockRequest === null
                ? '/api/v1/stock-requests'
                : '/api/v1/stock-requests/'.$stockRequest->getKey(),
            'method' => $stockRequest === null ? 'post' : 'put',
            'baseUrl' => url('/permintaan'),
            'today' => $periodValue,
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
                'parent_id' => (int) $facility->parent_id,
                'parent_label' => $facility->parent === null
                    ? ''
                    : $facility->parent->code.' — '.$facility->parent->name,
            ])->values()->all(),
            'fundSources' => $fundSources->map(fn ($source): array => [
                'id' => (int) $source->getKey(),
                'label' => $source->code.' — '.$source->name,
            ])->values()->all(),
            'initial' => [
                'facility_id' => $initialFacility,
                'fund_source_id' => $stockRequest?->fund_source_id,
                'request_type' => $stockRequest?->request_type ?? 'ROUTINE',
                'period' => $periodValue,
                'items' => $itemRows,
            ],
        ];
    @endphp

    <div x-data="requestForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    {{ $stockRequest === null ? __('distribution.requests.form.heading_create') : __('distribution.requests.form.heading_edit', ['number' => $stockRequest->request_number]) }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('distribution.requests.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('distribution.requests.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('distribution.requests.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.requests.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.requests.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('distribution.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        :selected="$initialFacility"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <div>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('distribution.fields.parent_facility') }}</span>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700" x-text="parentLabel || '—'"></p>
                        <p class="mt-1.5 text-xs text-slate-500">{{ __('distribution.requests.form.parent_auto') }}</p>
                    </div>

                    <x-inputs.select
                        name="request_type"
                        label="{{ __('distribution.fields.request_type') }}"
                        x-ref="requestTypeSelect"
                        x-model="requestType"
                        :selected="$stockRequest?->request_type ?? 'ROUTINE'"
                        :options="$requestTypeOptions"
                        :search="false"
                    />

                    <x-inputs.select
                        name="fund_source_id"
                        label="{{ __('distribution.fields.fund_source') }}"
                        x-ref="fundSourceSelect"
                        x-model="fundSourceId"
                        :selected="$stockRequest?->fund_source_id"
                        :options="$fundSourceOptions"
                        :search="false"
                    />

                    <x-inputs.date
                        name="period"
                        label="{{ __('distribution.fields.period') }}"
                        x-ref="periodInput"
                        x-on:change="period = $event.target.value"
                        x-on:input="period = $event.target.value"
                        :value="$periodValue"
                    />
                </div>

                <div class="border-t border-slate-100 px-5 py-3">
                    <p class="flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                        <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-blue-500" />
                        {{ __('distribution.requests.form.channel_note') }}
                    </p>
                </div>
            </div>

            <x-line-items
                title="{{ __('distribution.requests.form.items_title') }}"
                description="{{ __('distribution.requests.form.items_description') }}"
                add-label="{{ __('distribution.requests.form.items_add') }}"
                :columns="$itemColumns"
                :initial="$itemRows"
                error-prefix="items"
                x-on:line-items-change="onItemsChanged($event)"
            />

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('distribution.requests.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('distribution.requests.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ $stockRequest === null ? __('distribution.requests.form.save_create') : __('distribution.requests.form.save_edit') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
