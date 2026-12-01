@extends('layouts.app')

@section('title', __('inventory.usages.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'used_at', 'label' => __('inventory.usages.index.columns.date'), 'format' => 'date', 'sortable' => true],
            ['key' => 'drug.generic_name', 'label' => __('inventory.usages.index.columns.drug')],
            ['key' => 'qty_base', 'label' => __('inventory.usages.index.columns.qty'), 'format' => 'qty', 'align' => 'right', 'sortable' => true],
            ['key' => 'activity_type', 'label' => __('inventory.usages.index.columns.activity'), 'format' => 'enum', 'enum' => 'usage_activity', 'align' => 'center'],
            ['key' => 'facility.name', 'label' => __('inventory.usages.index.columns.facility'), 'hideOnMobile' => true],
            ['key' => 'fund_source.name', 'label' => __('inventory.usages.index.columns.fund_source'), 'hideOnMobile' => true],
            ['key' => 'voided_at', 'label' => __('inventory.usages.index.columns.voided'), 'format' => 'date', 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('inventory.usages.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'activity_type',
                'label' => __('inventory.fields.activity'),
                'options' => [
                    ['value' => '', 'label' => __('common.state.all')],
                    ['value' => 'prescription', 'label' => enum_label('usage_activity', 'prescription')],
                    ['value' => 'procedure', 'label' => enum_label('usage_activity', 'procedure')],
                    ['value' => 'outreach', 'label' => enum_label('usage_activity', 'outreach')],
                    ['value' => 'damaged', 'label' => enum_label('usage_activity', 'damaged')],
                    ['value' => 'expired', 'label' => enum_label('usage_activity', 'expired')],
                    ['value' => 'shrinkage', 'label' => enum_label('usage_activity', 'shrinkage')],
                ],
            ],
            [
                'key' => 'voided',
                'label' => __('inventory.fields.voided_at'),
                'options' => [
                    ['value' => '', 'label' => __('inventory.usages.index.filter_voided.all')],
                    ['value' => '0', 'label' => __('inventory.usages.index.filter_voided.active')],
                    ['value' => '1', 'label' => __('inventory.usages.index.filter_voided.voided')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/pemakaian') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('inventory.usages.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('inventory.usages.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('inventory.usages.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('inventory.usages.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('inventory.usages.index.table.title') }}"
            description="{{ __('inventory.usages.index.table.description') }}"
            endpoint="/api/v1/usages"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('inventory.usages.index.table.search') }}"
            empty-title="{{ __('inventory.usages.index.table.empty_title') }}"
            empty-message="{{ __('inventory.usages.index.table.empty_message') }}"
        />
    </div>
@endsection
