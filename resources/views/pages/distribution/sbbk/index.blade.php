@extends('layouts.app')

@section('title', $inTransit ? __('distribution.sbbk.in_transit.title') : __('distribution.sbbk.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'sbbk_number', 'label' => __('distribution.sbbk.index.columns.number'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'issued_at', 'label' => __('distribution.sbbk.index.columns.date'), 'format' => 'datetime', 'sortable' => true],
            ['key' => 'from_facility.name', 'label' => __('distribution.sbbk.index.columns.from')],
            ['key' => 'to_facility.name', 'label' => __('distribution.sbbk.index.columns.to')],
            ['key' => 'fund_source.name', 'label' => __('distribution.sbbk.index.columns.fund_source'), 'hideOnMobile' => true],
            ['key' => 'total_value', 'label' => __('distribution.sbbk.index.columns.value'), 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
        ];

        if ($inTransit) {
            $columns[] = ['key' => 'in_transit_days', 'label' => __('distribution.sbbk.index.columns.days'), 'format' => 'qty', 'align' => 'right'];
        }

        $columns[] = ['key' => 'status', 'label' => __('common.fields.status'), 'format' => 'enum', 'enum' => 'distribution_status', 'align' => 'center'];
        $columns[] = [
            'key' => 'actions',
            'label' => __('common.fields.actions'),
            'format' => 'actions',
            'align' => 'right',
            'actions' => [
                ['action' => 'detail', 'label' => __('distribution.sbbk.index.columns.view'), 'variant' => 'primary'],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'default' => $inTransit ? 'in_transit' : '',
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'in_transit', 'label' => enum_label('distribution_status', 'in_transit')],
                    ['value' => 'partially_received', 'label' => enum_label('distribution_status', 'partially_received')],
                    ['value' => 'received', 'label' => enum_label('distribution_status', 'received')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/distribusi') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    {{ $inTransit ? __('distribution.sbbk.in_transit.heading') : __('distribution.sbbk.index.heading') }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $inTransit ? __('distribution.sbbk.in_transit.description') : __('distribution.sbbk.index.description') }}
                </p>
            </div>

            @if (! $inTransit && $canCreate)
                <x-button :href="route('distribution.sbbk.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('distribution.sbbk.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ $inTransit ? __('distribution.sbbk.in_transit.table_title') : __('distribution.sbbk.index.table.title') }}"
            description="{{ $inTransit ? __('distribution.sbbk.in_transit.table_description') : __('distribution.sbbk.index.table.description') }}"
            endpoint="/api/v1/distributions"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('distribution.sbbk.index.table.search') }}"
            empty-title="{{ $inTransit ? __('distribution.sbbk.in_transit.empty_title') : __('distribution.sbbk.index.table.empty_title') }}"
            empty-message="{{ $inTransit ? __('distribution.sbbk.in_transit.empty_message') : __('distribution.sbbk.index.table.empty_message') }}"
        />
    </div>
@endsection
