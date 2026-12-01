@extends('layouts.app')

@section('title', __('distribution.requests.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'request_number', 'label' => __('distribution.requests.index.columns.number'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'period', 'label' => __('distribution.requests.index.columns.period'), 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('distribution.requests.index.columns.requester')],
            ['key' => 'parent_facility.name', 'label' => __('distribution.requests.index.columns.destination'), 'hideOnMobile' => true],
            ['key' => 'request_type', 'label' => __('distribution.requests.index.columns.type'), 'format' => 'enum', 'enum' => 'request_type', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'items_count', 'label' => __('distribution.requests.index.columns.items'), 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('common.fields.status'), 'format' => 'enum', 'enum' => 'request_status', 'align' => 'center'],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('distribution.requests.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('request_status', 'draft')],
                    ['value' => 'submitted', 'label' => enum_label('request_status', 'submitted')],
                    ['value' => 'approved', 'label' => enum_label('request_status', 'approved')],
                    ['value' => 'rejected', 'label' => enum_label('request_status', 'rejected')],
                    ['value' => 'shipped', 'label' => enum_label('request_status', 'shipped')],
                    ['value' => 'received', 'label' => enum_label('request_status', 'received')],
                ],
            ],
            [
                'key' => 'request_type',
                'label' => __('distribution.fields.request_type'),
                'options' => [
                    ['value' => '', 'label' => __('common.state.all')],
                    ['value' => 'ROUTINE', 'label' => enum_label('request_type', 'ROUTINE')],
                    ['value' => 'PROGRAM', 'label' => enum_label('request_type', 'PROGRAM')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/permintaan') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.requests.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('distribution.requests.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('distribution.requests.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('distribution.requests.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('distribution.requests.index.table.title') }}"
            description="{{ __('distribution.requests.index.table.description') }}"
            endpoint="/api/v1/stock-requests"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('distribution.requests.index.table.search') }}"
            empty-title="{{ __('distribution.requests.index.table.empty_title') }}"
            empty-message="{{ __('distribution.requests.index.table.empty_message') }}"
        />
    </div>
@endsection
