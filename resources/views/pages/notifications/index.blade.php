@extends('layouts.app')

@section('title', __('notifications.index.title'))

@section('content')
    @php
        $columns = [
            [
                'key' => 'title',
                'label' => __('notifications.index.columns.message'),
                'format' => 'stacked',
                'secondaryKey' => 'body',
                'sortable' => false,
            ],
            [
                'key' => 'category',
                'label' => __('notifications.index.columns.category'),
                'format' => 'enum',
                'enum' => 'notification_category',
                'sortable' => false,
                'hideOnMobile' => true,
            ],
            [
                'key' => 'created_at',
                'label' => __('notifications.index.columns.created_at'),
                'format' => 'datetime',
                'sortable' => false,
                'hideOnMobile' => true,
            ],
            [
                'key' => 'read',
                'label' => __('notifications.index.columns.status'),
                'format' => 'boolean',
                'trueLabel' => __('notifications.index.read'),
                'falseLabel' => __('notifications.index.unread_status'),
                'sortable' => false,
            ],
            [
                'key' => 'actions',
                'label' => __('common.fields.actions'),
                'format' => 'actions',
                'align' => 'right',
                'actions' => [
                    ['action' => 'open', 'label' => __('notifications.index.open'), 'variant' => 'primary'],
                    ['action' => 'mark_read', 'label' => __('notifications.index.mark_read'), 'variant' => 'secondary'],
                ],
            ],
        ];
    @endphp

    <div class="space-y-6" x-data="notificationPage">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('notifications.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('notifications.index.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('notifications.index.description') }}</p>
            </div>
            <x-button
                type="button"
                size="sm"
                variant="secondary"
                x-on:click="markAllRead()"
                x-bind:disabled="markingAll"
                loading-bind="markingAll"
                loading-text="{{ __('notifications.index.mark_all_read') }}"
            >
                {{ __('notifications.index.mark_all_read') }}
            </x-button>
        </div>

        <x-data-table
            title="{{ __('notifications.index.table.title') }}"
            endpoint="/api/v1/notifications"
            :columns="$columns"
            :per-page="20"
            search-placeholder="{{ __('notifications.index.table.search') }}"
            empty-title="{{ __('notifications.index.table.empty_title') }}"
            empty-message="{{ __('notifications.index.table.empty_message') }}"
        />
    </div>
@endsection
