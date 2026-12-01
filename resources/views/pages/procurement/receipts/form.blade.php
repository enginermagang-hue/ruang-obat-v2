@extends('layouts.app')

@section('title', __('procurement.receipts.form.title'))

@section('content')
    @php
        $facilityOptions = $facilities->map(fn ($facility): array => [
            'value' => (int) $facility->getKey(),
            'label' => $facility->code.' — '.$facility->name,
        ])->values()->all();

        $supplierOptions = $suppliers->map(fn ($supplier): array => [
            'value' => (int) $supplier->getKey(),
            'label' => $supplier->name,
        ])->values()->all();

        $fundSourceOptions = $fundSources->map(fn ($source): array => [
            'value' => (int) $source->getKey(),
            'label' => $source->code.' — '.$source->name,
        ])->values()->all();

        $drugOptions = $drugs->map(fn ($drug): array => [
            'value' => (int) $drug->getKey(),
            'label' => collect([$drug->generic_name, $drug->strength, $drug->dosage_form])->filter()->join(' · '),
        ])->values()->all();

        $orderOptions = collect($orders)->map(fn (array $order): array => [
            'value' => $order['id'],
            'label' => $order['label'],
        ])->values()->all();

        $conditionOptions = [
            ['value' => 'good', 'label' => __('procurement.receipts.form.condition_good')],
            ['value' => 'damaged', 'label' => __('procurement.receipts.form.condition_damaged')],
        ];

        $itemColumns = [
            ['key' => 'drug_id', 'label' => __('procurement.receipts.form.columns.drug'), 'type' => 'select', 'options' => $drugOptions, 'placeholder' => __('procurement.receipts.form.drug_placeholder'), 'col' => 'lg:col-span-4'],
            ['key' => 'packaging_id', 'label' => __('procurement.receipts.form.columns.packaging'), 'type' => 'async-select', 'dependsOn' => 'drug_id', 'endpoint' => '/api/v1/drugs/:value/packagings', 'optionLabel' => 'unit_name', 'optionSuffix' => 'qty_in_base', 'sync' => ['qty_in_base' => 'qty_in_base'], 'syncDefaults' => ['qty_in_base' => 1], 'placeholder' => __('procurement.receipts.form.packaging_placeholder'), 'col' => 'lg:col-span-3'],
            ['key' => 'batch_no', 'label' => __('procurement.receipts.form.columns.batch'), 'type' => 'text', 'placeholder' => __('procurement.receipts.form.batch_placeholder'), 'col' => 'lg:col-span-3'],
            ['key' => 'expired_date', 'label' => __('procurement.receipts.form.columns.expired'), 'type' => 'month', 'col' => 'lg:col-span-2'],
            ['key' => 'qty_pack', 'label' => __('procurement.receipts.form.columns.qty_pack'), 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1, 'col' => 'lg:col-span-2'],
            ['key' => 'qty_base', 'label' => __('procurement.receipts.form.columns.qty_base'), 'type' => 'computed', 'product' => ['qty_pack', 'qty_in_base'], 'format' => 'qty', 'align' => 'right', 'col' => 'lg:col-span-2'],
            ['key' => 'fund_source_id', 'label' => __('procurement.receipts.form.columns.fund_source'), 'type' => 'select', 'options' => $fundSourceOptions, 'placeholder' => __('procurement.receipts.form.fund_source_placeholder'), 'col' => 'lg:col-span-3'],
            ['key' => 'unit_price', 'label' => __('procurement.receipts.form.columns.price'), 'type' => 'currency', 'min' => 0, 'col' => 'lg:col-span-2'],
            ['key' => 'condition', 'label' => __('procurement.receipts.form.columns.condition'), 'type' => 'select', 'options' => $conditionOptions, 'default' => 'good', 'search' => false, 'col' => 'lg:col-span-3'],
            ['key' => 'subtotal', 'label' => __('procurement.receipts.form.columns.subtotal'), 'type' => 'computed', 'product' => ['qty_pack', 'qty_in_base', 'unit_price'], 'format' => 'money', 'total' => true, 'align' => 'right', 'col' => 'lg:col-span-4'],
        ];

        $config = [
            'endpoint' => '/api/v1/receipts',
            'baseUrl' => url('/penerimaan'),
            'facilities' => $facilities->map(fn ($facility): array => [
                'id' => (int) $facility->getKey(),
                'label' => $facility->code.' — '.$facility->name,
            ])->values()->all(),
            'suppliers' => $suppliers->map(fn ($supplier): array => [
                'id' => (int) $supplier->getKey(),
                'label' => $supplier->name,
            ])->values()->all(),
            'fundSources' => $fundSources->map(fn ($source): array => [
                'id' => (int) $source->getKey(),
                'label' => $source->code.' — '.$source->name,
            ])->values()->all(),
            'orders' => $orders,
            'today' => $today,
        ];
    @endphp

    <div x-data="receiptForm(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('procurement.receipts.form.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('procurement.receipts.form.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('procurement.receipts.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('procurement.receipts.form.back') }}
            </x-button>
        </div>

        <form x-on:submit.prevent="submit" class="space-y-6" novalidate>
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.receipts.form.document_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.receipts.form.document_description') }}</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-inputs.select
                            name="purchase_order_id"
                            label="{{ __('procurement.receipts.form.po') }}"
                            x-ref="orderSelect"
                            x-model="orderId"
                            x-on:change="applyOrder()"
                            :options="$orderOptions"
                            :search="count($orderOptions) >= 10"
                        />
                    </div>

                    <x-inputs.select
                        name="facility_id"
                        label="{{ __('procurement.fields.facility') }}"
                        x-ref="facilitySelect"
                        x-model="facilityId"
                        :options="$facilityOptions"
                        :search="false"
                    />

                    <x-inputs.select
                        name="supplier_id"
                        label="{{ __('procurement.receipts.form.supplier') }}"
                        x-ref="supplierSelect"
                        x-model="supplierId"
                        :options="$supplierOptions"
                        :search="false"
                    />

                    <x-inputs.text
                        name="invoice_no"
                        label="{{ __('procurement.receipts.form.invoice_no') }}"
                        placeholder="{{ __('procurement.receipts.form.invoice_placeholder') }}"
                        x-model="invoiceNo"
                    />

                    <x-inputs.date
                        name="received_at"
                        label="{{ __('procurement.receipts.form.received_at') }}"
                        x-ref="receivedAt"
                        x-on:change="receivedAtValue = $event.target.value"
                        x-on:input="receivedAtValue = $event.target.value"
                        :value="$today"
                    />
                </div>
            </div>

            <x-line-items
                title="{{ __('procurement.receipts.form.items_title') }}"
                description="{{ __('procurement.receipts.form.items_description') }}"
                add-label="{{ __('procurement.receipts.form.items_add') }}"
                :columns="$itemColumns"
                :initial="[]"
                error-prefix="items"
                x-ref="lineItems"
                x-on:line-items-change="onItemsChanged($event)"
            />

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.receipts.form.summary_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.receipts.form.summary_description') }}</p>

                    <div class="mt-4 flex items-end justify-between">
                        <span class="text-xs text-slate-500">{{ __('procurement.receipts.form.summary_total') }}</span>
                        <span class="text-2xl font-semibold tracking-tight text-slate-900" x-text="formatMoney(total)"></span>
                    </div>

                    <p x-show="overRemaining" x-cloak class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                        {{ __('procurement.receipts.form.over_remaining') }}
                    </p>
                </div>

                <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-5">
                    <h2 class="text-sm font-semibold text-blue-900">{{ __('procurement.receipts.form.columns.condition') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-blue-800">{{ __('procurement.receipts.form.damaged_hint') }}</p>
                </div>
            </div>

            <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <span x-text="message"></span>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="secondary" :href="route('procurement.receipts.index')">
                    {{ __('common.actions.cancel') }}
                </x-button>

                <x-button
                    type="submit"
                    loading-bind="loading"
                    loading-text="{{ __('procurement.receipts.form.saving') }}"
                    x-bind:disabled="!canSubmit"
                >
                    {{ __('procurement.receipts.form.save') }}
                </x-button>
            </div>
        </form>
    </div>
@endsection
