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
                ['action' => 'detail', 'icon' => 'eye', 'label' => __('distribution.sbbk.index.columns.view'), 'variant' => 'primary'],
            ],
        ];

        $remoteSelect = [
            'search' => true,
            'config' => [
                'apiSearchQueryKey' => 'q',
                'apiDataPart' => 'data',
                'apiTotalPath' => 'meta.total',
                'apiFieldsMap' => [
                    'id' => 'id',
                    'val' => 'id',
                    'title' => 'name',
                    'page' => 'page',
                    'limit' => 'per_page',
                ],
                'apiLoadMore' => [
                    'perPage' => 20,
                    'scrollThreshold' => 80,
                ],
                'dropdownClasses' => 'z-[110] max-h-72 w-80 overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
            ],
        ];

        $statusFilter = [
            'key' => 'status',
            'label' => __('common.fields.status'),
            'default' => $inTransit ? 'in_transit' : '',
            'options' => [
                ['value' => '', 'label' => __('common.filters.all_status')],
                ['value' => 'in_transit', 'label' => enum_label('distribution_status', 'in_transit')],
                ['value' => 'partially_received', 'label' => enum_label('distribution_status', 'partially_received')],
                ['value' => 'received', 'label' => enum_label('distribution_status', 'received')],
            ],
        ];

        $fromFacilityFilter = [
            'key' => 'from_facility_id',
            'label' => __('distribution.sbbk.index.columns.from'),
            'placeholder' => __('distribution.sbbk.index.filters.all_from_facilities'),
            'wrapperClass' => 'w-full sm:w-60',
            ...$remoteSelect,
            'config' => [
                ...$remoteSelect['config'],
                'apiUrl' => '/api/v1/facilities',
                'apiQuery' => 'is_active=1&sort=name&direction=asc',
                'searchPlaceholder' => __('distribution.sbbk.index.filters.search_facility'),
            ],
        ];

        $toFacilityFilter = [
            'key' => 'to_facility_id',
            'label' => __('distribution.sbbk.index.columns.to'),
            'placeholder' => __('distribution.sbbk.index.filters.all_to_facilities'),
            'wrapperClass' => 'w-full sm:w-60',
            ...$remoteSelect,
            'config' => [
                ...$remoteSelect['config'],
                'apiUrl' => '/api/v1/facilities',
                'apiQuery' => 'is_active=1&sort=name&direction=asc',
                'searchPlaceholder' => __('distribution.sbbk.index.filters.search_facility'),
            ],
        ];

        $fundSourceFilter = [
            'key' => 'fund_source_id',
            'label' => __('distribution.sbbk.index.columns.fund_source'),
            'placeholder' => __('distribution.sbbk.index.filters.all_fund_sources'),
            'wrapperClass' => 'w-full sm:w-60',
            ...$remoteSelect,
            'config' => [
                ...$remoteSelect['config'],
                'apiUrl' => '/api/v1/fund-sources',
                'apiQuery' => 'sort=name&direction=asc',
                'searchPlaceholder' => __('distribution.sbbk.index.filters.search_fund_sources'),
            ],
        ];

        $issuedFromFilter = [
            'key' => 'from',
            'type' => 'date',
            'label' => __('distribution.sbbk.index.filters.issued_from'),
            'placeholder' => __('distribution.sbbk.index.filters.issued_from'),
        ];

        $issuedToFilter = [
            'key' => 'to',
            'type' => 'date',
            'label' => __('distribution.sbbk.index.filters.issued_to'),
            'placeholder' => __('distribution.sbbk.index.filters.issued_to'),
        ];

        // Drawer filter memakai 2 kolom: pasangan yang berhubungan diletakkan
        // sebaris agar keenam filter muat dalam tiga baris, bukan enam.
        $filters = [
            ['columns' => 2, 'filters' => [$statusFilter, $fundSourceFilter]],
            ['columns' => 2, 'filters' => [$fromFacilityFilter, $toFacilityFilter]],
            ['columns' => 2, 'filters' => [$issuedFromFilter, $issuedToFilter]],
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
            endpoint="/api/v1/distributions"
            :columns="$columns"
            :filters="$filters"
            filterMode="overlay"
            :per-page="20"
            :inlineFilters="3"
            filter-panel-width="34rem"
            search-placeholder="{{ __('distribution.sbbk.index.table.search') }}"
            empty-title="{{ $inTransit ? __('distribution.sbbk.in_transit.empty_title') : __('distribution.sbbk.index.table.empty_title') }}"
            empty-message="{{ $inTransit ? __('distribution.sbbk.in_transit.empty_message') : __('distribution.sbbk.index.table.empty_message') }}"
        />
    </div>
@endsection
