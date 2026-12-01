@extends('layouts.app')

@section('title', __('distribution.bast.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'bast_number', 'label' => __('distribution.bast.index.columns.number'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'received_at', 'label' => __('distribution.bast.index.columns.received_at'), 'format' => 'date', 'sortable' => true],
            ['key' => 'distribution.sbbk_number', 'label' => __('distribution.bast.index.columns.sbbk'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'distribution.from_facility.name', 'label' => __('distribution.bast.index.columns.from')],
            ['key' => 'distribution.to_facility.name', 'label' => __('distribution.bast.index.columns.to')],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('distribution.bast.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/bast') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.bast.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('distribution.bast.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('distribution.bast.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('distribution.bast.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('distribution.bast.index.table.title') }}"
            description="{{ __('distribution.bast.index.table.description') }}"
            endpoint="/api/v1/bast"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('distribution.bast.index.table.search') }}"
            empty-title="{{ __('distribution.bast.index.table.empty_title') }}"
            empty-message="{{ __('distribution.bast.index.table.empty_message') }}"
        />
    </div>
@endsection
