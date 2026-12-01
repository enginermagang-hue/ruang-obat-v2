@extends('layouts.app')

@section('title', $opname === null ? __('inventory.opnames.form.title_create') : __('inventory.opnames.form.title_edit'))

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

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('inventory.opnames.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('inventory.opnames.form.drug_placeholder'), 'col' => 'lg:col-span-4'],
            [
                'key' => 'batch_no',
                'label' => __('inventory.opnames.form.columns.lot'),
                'type' => 'lot',
                'dependsOn' => 'drug_id',
                'endpoint' => '/api/v1/stock-lots',
                'autoSelect' => true,
                'sync' => ['stock_lot_id' => 'id', 'system_qty_base' => 'qty_on_hand_base', 'physical_qty_base' => 'qty_on_hand_base', 'expired_date' => 'expired_date'],
                'syncDefaults' => ['stock_lot_id' => '', 'system_qty_base' => 0, 'physical_qty_base' => 0, 'expired_date' => ''],
                'placeholder' => __('inventory.opnames.form.lot_placeholder'),
                'col' => 'lg:col-span-4',
            ],
            ['key' => 'system_qty_base', 'label' => __('inventory.opnames.form.columns.system'), 'type' => 'computed', 'product' => ['system_qty_base'], 'format' => 'qty', 'align' => 'right', 'col' => 'lg:col-span-2'],
            ['key' => 'physical_qty_base', 'label' => __('inventory.opnames.form.columns.physical'), 'type' => 'number', 'min' => 0, 'step' => 1, 'default' => 0, 'col' => 'lg:col-span-2'],
            ['key' => 'difference', 'label' => __('inventory.opnames.form.columns.difference'), 'type' => 'computed', 'difference' => ['physical_qty_base', 'system_qty_base'], 'format' => 'signed_qty', 'align' => 'right', 'col' => 'lg:col-span-2'],
            ['key' => 'reason', 'label' => __('inventory.opnames.form.columns.reason'), 'type' => 'text', 'placeholder' => __('inventory.opnames.form.reason_placeholder'), 'col' => 'lg:col-span-4'],
            ['key' => 'photo', 'label' => __('inventory.opnames.form.columns.photo'), 'type' => 'photo', 'col' => 'lg:col-span-3'],
        ];

        $itemRows = $opname === null
            ? []
            : $opname->lines->map(fn ($line): array => [
                'drug_id' => (int) ($line->stockLot?->drug_id ?? 0),
                'batch_no' => $line->stockLot?->batch_no ?? '',
                'stock_lot_id' => (int) $line->stock_lot_id,
                'system_qty_base' => (float) $line->system_qty_base,
                'physical_qty_base' => (float) $line->physical_qty_base,
                'reason' => (string) ($line->reason ?? ''),
                'photo_path' => $line->photo_path,
            ])->values()->all();

        $periodValue = $opname?->period?->toDateString() ?? $today;

        $initialFacility = $opname?->facility_id;
        if ($initialFacility === null && $facilities->count() === 1) {
            $initialFacility = (int) $facilities->first()->getKey();
        }

        $config = [
            'mode' => $opname === null ? 'create' : 'edit',
            'endpoint' => $opname === null
                ? '/api/v1/stock-opnames'
                : '/api/v1/stock-opnames/'.$opname->getKey(),
            'method' => $opname === null ? 'post' : 'put',
            'baseUrl' => url('/opname'),
            'today' => $periodValue,
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
                'type' => $facility->type,
            ])->values()->all(),
            'initial' => [
                'facility_id' => $initialFacility,
                'period' => $periodValue,
                'items' => $itemRows,
            ],
        ];
    @endphp

    <div x-data="opnameDraftForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    {{ $opname === null ? __('inventory.opnames.form.heading_create') : __('inventory.opnames.form.heading_edit', ['id' => $opname->getKey()]) }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('inventory.opnames.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('inventory.opnames.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('inventory.opnames.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.opnames.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('inventory.opnames.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('inventory.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        :selected="$initialFacility"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <x-inputs.date
                        name="period"
                        label="{{ __('inventory.fields.period') }}"
                        x-ref="periodInput"
                        x-on:change="period = $event.target.value"
                        x-on:input="period = $event.target.value"
                        :value="$periodValue"
                    />
                </div>
            </div>

            <x-line-items
                title="{{ __('inventory.opnames.form.items_title') }}"
                description="{{ __('inventory.opnames.form.items_description') }}"
                add-label="{{ __('inventory.opnames.form.items_add') }}"
                :columns="$itemColumns"
                :initial="$itemRows"
                error-prefix="lines"
                x-ref="lineItems"
                x-on:line-items-change="onItemsChanged($event)"
            />

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('inventory.opnames.form.columns.physical') }}</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-emerald-700">
                        <span x-text="surplusCount"></span>
                    </p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('inventory.opnames.form.columns.difference') }}</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-red-600">
                        <span x-text="shortageCount"></span>
                    </p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('inventory.opnames.form.columns.difference') }}</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-slate-800" x-text="netDiff"></p>
                </div>
            </div>

            <p class="flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-blue-500" />
                <span>{{ __('inventory.opnames.form.draft_note') }} {{ __('inventory.opnames.form.photo_hint') }}</span>
            </p>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('inventory.opnames.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('inventory.opnames.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ $opname === null ? __('inventory.opnames.form.save_create') : __('inventory.opnames.form.save_edit') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
