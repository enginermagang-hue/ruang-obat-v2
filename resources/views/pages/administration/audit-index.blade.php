@extends('layouts.app')

@section('title', __('administration.audit.index.title'))

@section('content')
    @php
        $columns = [
            ['key' => 'created_at', 'label' => __('administration.audit.index.columns.time'), 'format' => 'datetime', 'sortable' => true],
            ['key' => 'event_group', 'label' => __('administration.audit.index.columns.group'), 'format' => 'enum', 'enum' => 'audit_event_group', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'event', 'label' => __('administration.audit.index.columns.event'), 'format' => 'mono'],
            ['key' => 'user.name', 'label' => __('administration.audit.index.columns.user'), 'hideOnMobile' => true],
            ['key' => 'facility.name', 'label' => __('administration.audit.index.columns.facility'), 'hideOnMobile' => true],
            ['key' => 'doc_ref', 'label' => __('administration.audit.index.columns.doc_ref'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'ip_address', 'label' => __('administration.audit.index.columns.ip'), 'format' => 'mono', 'hideOnMobile' => true],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'detail', 'label' => __('administration.audit.index.columns.view'), 'variant' => 'primary'],
                ],
            ],
        ];

        $groups = ['AUTH', 'PO', 'RECEIPT', 'DISTRIBUTION', 'BAST', 'USAGE', 'OPNAME', 'RETURN', 'DESTRUCTION', 'MASTER'];

        $groupOptions = collect($groups)
            ->map(fn (string $group): array => ['value' => $group, 'label' => enum_label('audit_event_group', $group)])
            ->prepend(['value' => '', 'label' => __('common.state.all')])
            ->values()
            ->all();

        $filters = [
            [
                'key' => 'event_group',
                'label' => __('administration.audit.index.columns.group'),
                'options' => $groupOptions,
            ],
        ];
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="if ($event.detail.action === 'detail') window.location.assign('{{ url('/audit') }}/' + $event.detail.row.id)"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('administration.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('administration.audit.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('administration.audit.index.description') }}</p>
            </div>
        </div>

        <x-data-table
            title="{{ __('administration.audit.index.table.title') }}"
            description="{{ __('administration.audit.index.table.description') }}"
            endpoint="/api/v1/audit-logs"
            :columns="$columns"
            :filters="$filters"
            :per-page="20"
            default-direction="desc"
            search-placeholder="{{ __('administration.audit.index.table.search') }}"
            empty-title="{{ __('administration.audit.index.table.empty_title') }}"
            empty-message="{{ __('administration.audit.index.table.empty_message') }}"
        />
    </div>
@endsection
