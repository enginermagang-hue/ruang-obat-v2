@extends('layouts.app')

@section('title', __('inventory.opnames.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'period', 'label' => __('inventory.opnames.index.columns.period'), 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('inventory.opnames.index.columns.facility')],
            ['key' => 'lines_count', 'label' => __('inventory.opnames.index.columns.lines'), 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('inventory.opnames.index.columns.status'), 'format' => 'enum', 'enum' => 'opname_status', 'align' => 'center'],
            ['key' => 'creator.name', 'label' => __('inventory.opnames.index.columns.creator'), 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('inventory.opnames.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('opname_status', 'draft')],
                    ['value' => 'pending', 'label' => enum_label('opname_status', 'pending')],
                    ['value' => 'approved', 'label' => enum_label('opname_status', 'approved')],
                    ['value' => 'rejected', 'label' => enum_label('opname_status', 'rejected')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/opname') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('inventory.opnames.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('inventory.opnames.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('inventory.opnames.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('inventory.opnames.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('inventory.opnames.index.table.title') }}"
            description="{{ __('inventory.opnames.index.table.description') }}"
            endpoint="/api/v1/stock-opnames"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('inventory.opnames.index.table.search') }}"
            empty-title="{{ __('inventory.opnames.index.table.empty_title') }}"
            empty-message="{{ __('inventory.opnames.index.table.empty_message') }}"
        />
    </div>
@endsection
