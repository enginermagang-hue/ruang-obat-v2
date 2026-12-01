@extends('layouts.app')

@section('title', __('planning.forecast.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'drug.generic_name', 'label' => __('planning.forecast.index.columns.drug')],
            ['key' => 'facility.name', 'label' => __('planning.forecast.index.columns.facility'), 'hideOnMobile' => true],
            ['key' => 'architecture', 'label' => __('planning.forecast.index.columns.architecture'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('planning.forecast.index.columns.status'), 'format' => 'enum', 'enum' => 'forecast_status', 'align' => 'center'],
            ['key' => 'mape', 'label' => __('planning.forecast.index.columns.mape'), 'format' => 'percent', 'align' => 'right', 'sortable' => true],
            ['key' => 'smape', 'label' => __('planning.forecast.index.columns.smape'), 'format' => 'percent', 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'rmse', 'label' => __('planning.forecast.index.columns.rmse'), 'format' => 'qty', 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'trained_at', 'label' => __('planning.forecast.index.columns.trained_at'), 'format' => 'date', 'sortable' => true, 'hideOnMobile' => true],
            ['key' => 'model_version', 'label' => __('planning.forecast.index.columns.version'), 'align' => 'right', 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('planning.forecast.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'training', 'label' => enum_label('forecast_status', 'training')],
                    ['value' => 'ready', 'label' => enum_label('forecast_status', 'ready')],
                    ['value' => 'failed', 'label' => enum_label('forecast_status', 'failed')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/prediksi') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.forecast.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.forecast.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('planning.forecast.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('planning.forecast.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('planning.forecast.index.table.title') }}"
            description="{{ __('planning.forecast.index.table.description') }}"
            endpoint="/api/v1/forecast-models"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('planning.forecast.index.table.search') }}"
            empty-title="{{ __('planning.forecast.index.table.empty_title') }}"
            empty-message="{{ __('planning.forecast.index.table.empty_message') }}"
        />
    </div>
@endsection
