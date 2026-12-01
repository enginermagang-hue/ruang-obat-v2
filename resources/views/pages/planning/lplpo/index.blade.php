@extends('layouts.app')

@section('title', __('planning.lplpo.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'period_month', 'label' => __('planning.lplpo.index.columns.period'), 'format' => 'date', 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('planning.lplpo.index.columns.facility')],
            ['key' => 'period_type', 'label' => __('planning.lplpo.index.columns.type'), 'format' => 'enum', 'enum' => 'period_type', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'lines_count', 'label' => __('planning.lplpo.index.columns.lines'), 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('planning.lplpo.index.columns.status'), 'format' => 'enum', 'enum' => 'lplpo_status', 'align' => 'center'],
            ['key' => 'generator.name', 'label' => __('planning.lplpo.index.columns.creator'), 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('planning.lplpo.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('lplpo_status', 'draft')],
                    ['value' => 'submitted', 'label' => enum_label('lplpo_status', 'submitted')],
                    ['value' => 'approved', 'label' => enum_label('lplpo_status', 'approved')],
                    ['value' => 'rejected', 'label' => enum_label('lplpo_status', 'rejected')],
                ],
            ],
            [
                'key' => 'period_type',
                'label' => __('planning.fields.period_type'),
                'options' => [
                    ['value' => '', 'label' => __('common.state.all')],
                    ['value' => 'MONTHLY', 'label' => enum_label('period_type', 'MONTHLY')],
                    ['value' => 'QUARTERLY', 'label' => enum_label('period_type', 'QUARTERLY')],
                ],
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/lplpo') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.lplpo.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.lplpo.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('planning.lplpo.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('planning.lplpo.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('planning.lplpo.index.table.title') }}"
            description="{{ __('planning.lplpo.index.table.description') }}"
            endpoint="/api/v1/lplpo-reports"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('planning.lplpo.index.table.search') }}"
            empty-title="{{ __('planning.lplpo.index.table.empty_title') }}"
            empty-message="{{ __('planning.lplpo.index.table.empty_message') }}"
        />
    </div>
@endsection
