@extends('layouts.app')

@section('title', __('procurement.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'po_number', 'label' => __('procurement.index.columns.po_number'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'created_at', 'label' => __('procurement.index.columns.date'), 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('procurement.fields.facility')],
            ['key' => 'supplier.name', 'label' => __('procurement.index.columns.supplier')],
            ['key' => 'fund_source.name', 'label' => __('procurement.fields.fund_source'), 'hideOnMobile' => true],
            ['key' => 'total_amount', 'label' => __('procurement.index.columns.total'), 'format' => 'currency', 'align' => 'right', 'sortable' => true],
            ['key' => 'status', 'label' => __('common.fields.status'), 'format' => 'enum', 'enum' => 'po_status', 'align' => 'center'],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('procurement.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('po_status', 'draft')],
                    ['value' => 'submitted', 'label' => enum_label('po_status', 'submitted')],
                    ['value' => 'approved', 'label' => enum_label('po_status', 'approved')],
                    ['value' => 'partial', 'label' => enum_label('po_status', 'partial')],
                    ['value' => 'closed', 'label' => enum_label('po_status', 'closed')],
                    ['value' => 'cancelled', 'label' => enum_label('po_status', 'cancelled')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/purchase-order') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('procurement.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('procurement.index.description') }}
                </p>
            </div>

            @if ($canCreate)
                <x-button :href="route('procurement.purchase-orders.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('procurement.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('procurement.index.table.title') }}"
            description="{{ __('procurement.index.table.description') }}"
            endpoint="/api/v1/purchase-orders"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('procurement.index.table.search') }}"
            empty-title="{{ __('procurement.index.table.empty_title') }}"
            empty-message="{{ __('procurement.index.table.empty_message') }}"
        />
    </div>
@endsection
