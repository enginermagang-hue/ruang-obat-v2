@extends('layouts.app')

@section('title', __('procurement.receipts.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'receipt_number', 'label' => __('procurement.receipts.index.columns.number'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'received_at', 'label' => __('procurement.receipts.index.columns.date'), 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('procurement.fields.facility')],
            ['key' => 'supplier.name', 'label' => __('procurement.fields.supplier'), 'hideOnMobile' => true],
            ['key' => 'purchase_order.po_number', 'label' => __('procurement.receipts.index.columns.po'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'total_amount', 'label' => __('procurement.receipts.index.columns.total'), 'format' => 'currency', 'align' => 'right', 'sortable' => true],
            ['key' => 'status', 'label' => __('common.fields.status'), 'format' => 'enum', 'enum' => 'receipt_status', 'align' => 'center'],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('procurement.receipts.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('receipt_status', 'draft')],
                    ['value' => 'posted', 'label' => enum_label('receipt_status', 'posted')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/penerimaan') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('procurement.receipts.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('procurement.receipts.index.description') }}
                </p>
            </div>

            @if ($canCreate)
                <x-button :href="route('procurement.receipts.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('procurement.receipts.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('procurement.receipts.index.table.title') }}"
            description="{{ __('procurement.receipts.index.table.description') }}"
            endpoint="/api/v1/receipts"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('procurement.receipts.index.table.search') }}"
            empty-title="{{ __('procurement.receipts.index.table.empty_title') }}"
            empty-message="{{ __('procurement.receipts.index.table.empty_message') }}"
        />
    </div>
@endsection
