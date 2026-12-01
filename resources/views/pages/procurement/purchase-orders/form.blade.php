@extends('layouts.app')

@section('title', $order === null ? __('procurement.form.title_create') : __('procurement.form.title_edit'))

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

        $supplierOptions = $suppliers->map(fn ($supplier): array => [
            'value' => (int) $supplier->getKey(),
            'label' => $supplier->name,
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('procurement.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('procurement.form.drug_placeholder'), 'col' => 'lg:col-span-4'],
            ['key' => 'packaging_id', 'label' => __('procurement.form.columns.packaging'), 'type' => 'async-select', 'dependsOn' => 'drug_id', 'endpoint' => '/api/v1/drugs/:value/packagings', 'optionLabel' => 'unit_name', 'optionSuffix' => 'qty_in_base', 'placeholder' => __('procurement.form.packaging_placeholder'), 'col' => 'lg:col-span-3'],
            ['key' => 'qty_pack', 'label' => __('procurement.form.columns.qty'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-2'],
            ['key' => 'unit_price', 'label' => __('procurement.form.columns.unit_price'), 'type' => 'currency', 'min' => 0, 'col' => 'lg:col-span-2'],
            ['key' => 'subtotal', 'label' => __('procurement.form.columns.subtotal'), 'type' => 'computed', 'product' => ['qty_pack', 'unit_price'], 'format' => 'money', 'total' => true, 'align' => 'right', 'col' => 'lg:col-span-1'],
        ];

        $itemRows = $order === null
            ? []
            : $order->items->map(fn ($item): array => [
                'drug_id' => (int) $item->drug_id,
                'packaging_id' => $item->packaging_id === null ? '' : (int) $item->packaging_id,
                'qty_pack' => (float) $item->qty_pack,
                'unit_price' => (float) $item->unit_price,
            ])->values()->all();

        $config = [
            'mode' => $order === null ? 'create' : 'edit',
            'endpoint' => $order === null ? '/api/v1/purchase-orders' : '/api/v1/purchase-orders/'.$order->getKey(),
            'method' => $order === null ? 'post' : 'put',
            'baseUrl' => url('/purchase-order'),
            'year' => $year,
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'type' => $facility->type,
                'is_blud' => (bool) $facility->is_blud,
            ])->values()->all(),
            'fundSources' => $fundSources->map(fn ($source): array => [
                'id' => (int) $source->getKey(),
                'code' => $source->code,
                'name' => $source->name,
                'tipe_penyaluran' => $source->tipe_penyaluran,
            ])->values()->all(),
            'suppliers' => $suppliers->map(fn ($supplier): array => [
                'id' => (int) $supplier->getKey(),
                'name' => $supplier->name,
            ])->values()->all(),
            'initial' => [
                'facility_id' => $order?->facility_id,
                'fund_source_id' => $order?->fund_source_id,
                'supplier_id' => $order?->supplier_id,
                'external_sp_no' => $order?->external_sp_no,
                'dpa_ref' => $order?->dpa_ref,
                'notes' => $order?->notes,
                'items' => $itemRows,
            ],
        ];
    @endphp

    <div x-data="poForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    {{ $order === null ? __('procurement.form.heading_create') : __('procurement.form.heading_edit', ['number' => $order->po_number]) }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('procurement.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('procurement.purchase-orders.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('procurement.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('procurement.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        x-on:change="syncBudget()"
                        :selected="$order?->facility_id"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <x-inputs.select
                        name="fund_source_id"
                        label="{{ __('procurement.fields.fund_source') }}"
                        x-ref="fundSourceSelect"
                        x-model="fundSourceId"
                        x-on:change="syncBudget()"
                        :selected="$order?->fund_source_id"
                        :options="$fundSourceOptions"
                        :search="false"
                    />

                    <x-inputs.select
                        name="supplier_id"
                        label="{{ __('procurement.form.supplier') }}"
                        x-ref="supplierSelect"
                        x-model="supplierId"
                        :selected="$order?->supplier_id"
                        :options="$supplierOptions"
                        :search="false"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-inputs.text
                            name="external_sp_no"
                            label="{{ __('procurement.form.sp_no') }}"
                            placeholder="SP/2026/001"
                            x-model="externalSpNo"
                            :value="$order?->external_sp_no"
                        />
                        <x-inputs.text
                            name="dpa_ref"
                            label="{{ __('procurement.form.dpa_ref') }}"
                            placeholder="DPA-SKPD/2026"
                            x-model="dpaRef"
                            :value="$order?->dpa_ref"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <x-inputs.textarea
                            name="notes"
                            label="{{ __('procurement.form.notes') }}"
                            placeholder="{{ __('procurement.form.notes_placeholder') }}"
                            :rows="2"
                            x-model="notes"
                            :value="$order?->notes"
                        />
                    </div>

                    <div x-show="channelError !== ''" x-cloak class="sm:col-span-2">
                        <div class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            <span x-text="channelError"></span>
                        </div>
                    </div>
                </div>
            </div>

            <x-line-items
                title="{{ __('procurement.form.items_title') }}"
                description="{{ __('procurement.form.items_description') }}"
                add-label="{{ __('procurement.form.items_add') }}"
                :columns="$itemColumns"
                :initial="$itemRows"
                error-prefix="items"
                x-on:line-items-change="onItemsChanged($event)"
            />

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.form.budget_title', ['year' => $year]) }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.form.budget_description') }}</p>

                    <div x-show="budgetLoading" class="mt-4 h-16 animate-pulse rounded-lg bg-slate-100" aria-hidden="true"></div>

                    <p x-show="!budgetLoading && budget === null" x-cloak class="mt-4 rounded-lg border border-dashed border-slate-200 px-3 py-3 text-xs text-slate-500">
                        {{ __('procurement.form.budget_unavailable') }}
                    </p>

                    <dl x-show="!budgetLoading && budget !== null" x-cloak class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">{{ __('procurement.form.budget_pagu') }}</dt>
                            <dd class="font-medium text-slate-800" x-text="formatMoney(budget?.pagu)"></dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">{{ __('procurement.form.budget_committed') }}</dt>
                            <dd class="font-medium text-slate-800" x-text="formatMoney(budget?.committed)"></dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-100 pt-2">
                            <dt class="text-slate-500">{{ __('procurement.form.budget_remaining') }}</dt>
                            <dd class="font-semibold" :class="overBudget ? 'text-red-600' : 'text-emerald-700'" x-text="formatMoney(budgetRemaining)"></dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.form.summary_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.form.summary_description') }}</p>

                    <div class="mt-4 flex items-end justify-between">
                        <span class="text-xs text-slate-500">{{ __('procurement.form.summary_total') }}</span>
                        <span class="text-2xl font-semibold tracking-tight" :class="overBudget ? 'text-red-600' : 'text-slate-900'" x-text="formatMoney(total)"></span>
                    </div>

                    <p x-show="overBudget" x-cloak class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                        {{ __('procurement.form.over_budget') }}
                    </p>
                </div>
            </div>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('procurement.purchase-orders.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('procurement.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ $order === null ? __('procurement.form.save_create') : __('procurement.form.save_edit') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
