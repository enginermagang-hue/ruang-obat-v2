@extends('layouts.app')

@section('title', __('planning.rko.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'year', 'label' => __('planning.rko.index.columns.year'), 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('planning.rko.index.columns.facility')],
            ['key' => 'source_channel', 'label' => __('planning.rko.index.columns.channel'), 'format' => 'enum', 'enum' => 'source_channel', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'lines_count', 'label' => __('planning.rko.index.columns.lines'), 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'status', 'label' => __('planning.rko.index.columns.status'), 'format' => 'enum', 'enum' => 'rko_status', 'align' => 'center'],
            ['key' => 'creator.name', 'label' => __('planning.rko.index.columns.creator'), 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('planning.rko.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $yearOptions = collect(range((int) now()->year, (int) now()->year - 3))
            ->map(fn (int $year): array => ['value' => (string) $year, 'label' => (string) $year])
            ->prepend(['value' => '', 'label' => __('common.state.all')])
            ->values()
            ->all();

        $filters = [
            [
                'key' => 'status',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => 'draft', 'label' => enum_label('rko_status', 'draft')],
                    ['value' => 'submitted', 'label' => enum_label('rko_status', 'submitted')],
                    ['value' => 'verified', 'label' => enum_label('rko_status', 'verified')],
                    ['value' => 'rejected', 'label' => enum_label('rko_status', 'rejected')],
                    ['value' => 'sent', 'label' => enum_label('rko_status', 'sent')],
                ],
            ],
            [
                'key' => 'year',
                'label' => __('planning.fields.year'),
                'options' => $yearOptions,
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/rko') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.rko.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('planning.rko.index.description') }}</p>
            </div>

            @if ($canCreate)
                <x-button :href="route('planning.rko.create')">
                    <x-slot:icon><x-icon name="plus" class="size-4" /></x-slot:icon>
                    {{ __('planning.rko.index.create') }}
                </x-button>
            @endif
        </div>

        <x-data-table
            title="{{ __('planning.rko.index.table.title') }}"
            description="{{ __('planning.rko.index.table.description') }}"
            endpoint="/api/v1/rkos"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            search-placeholder="{{ __('planning.rko.index.table.search') }}"
            empty-title="{{ __('planning.rko.index.table.empty_title') }}"
            empty-message="{{ __('planning.rko.index.table.empty_message') }}"
        />
    </div>
@endsection
