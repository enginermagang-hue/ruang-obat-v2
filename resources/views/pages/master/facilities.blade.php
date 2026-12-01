@extends('layouts.app')

@section('title', __('master.facilities.title'))

@section('content')
    @php
        $actions = [];

        if ($canManage) {
            $actions[] = ['action' => 'edit', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDelete) {
            $actions[] = ['action' => 'delete', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $columns = [
            ['key' => 'code', 'label' => __('common.fields.code'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'name', 'label' => __('master.facilities.columns.name'), 'sortable' => true],
            ['key' => 'type', 'label' => __('common.fields.type'), 'format' => 'enum', 'enum' => 'facility_type'],
            ['key' => 'parent.name', 'label' => __('master.facilities.columns.parent'), 'hideOnMobile' => true],
            ['key' => 'is_blud', 'label' => __('master.facilities.columns.blud'), 'format' => 'boolean', 'align' => 'center', 'hideOnMobile' => true],
            ['key' => 'is_active', 'label' => __('common.fields.status'), 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
            [
                'key' => 'type',
                'label' => __('common.fields.type'),
                'options' => array_merge(
                    [['value' => '', 'label' => __('common.filters.all_type')]],
                    collect(__('enums.facility_type'))
                        ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                        ->values()
                        ->all(),
                ),
            ],
            [
                'key' => 'is_active',
                'label' => __('common.fields.status'),
                'options' => [
                    ['value' => '', 'label' => __('common.filters.all_status')],
                    ['value' => '1', 'label' => __('common.state.active')],
                    ['value' => '0', 'label' => __('common.state.inactive')],
                ],
            ],
        ];

        $typeOptions = __('enums.facility_type');
        $parentOptions = $parents->mapWithKeys(fn ($parent): array => [$parent->id => $parent->code.' — '.$parent->name])->all();
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('facility-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('master.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('master.facilities.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('master.facilities.description') }}</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="facility-form"
                    title="{{ __('master.facilities.form.title') }}"
                    edit-title="{{ __('master.facilities.form.edit_title') }}"
                    endpoint="/api/v1/facilities"
                    endpoint-template="/api/v1/facilities/:id"
                    max-width="max-w-xl"
                    success-message="{{ __('master.facilities.form.success') }}"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-inputs.text name="code" label="{{ __('common.fields.code') }}" placeholder="PKM-03" required />
                        <x-inputs.text name="name" label="{{ __('master.facilities.form.name') }}" placeholder="Puskesmas Contoh" required />
                        <x-inputs.select name="type" label="{{ __('common.fields.type') }}" :options="$typeOptions" :search="false" required />
                        <x-inputs.select name="parent_id" label="{{ __('master.facilities.form.parent') }}" :options="$parentOptions" :search="true" />
                        <x-inputs.text name="emonev_account" label="{{ __('master.facilities.form.emonev_account') }}" placeholder="1.01.02.01" />
                        <x-inputs.text name="phone" label="{{ __('master.facilities.form.phone') }}" placeholder="021-0000000" />
                        <div class="sm:col-span-2">
                            <x-inputs.text name="address" label="{{ __('master.facilities.form.address') }}" placeholder="Jl. Contoh No. 1" />
                        </div>
                        <x-inputs.switch name="is_blud" label="{{ __('master.facilities.form.blud') }}" />
                        <x-inputs.switch name="is_active" label="{{ __('master.facilities.form.active') }}" :checked="true" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="{{ __('master.facilities.table.title') }}"
            description="{{ __('master.facilities.table.description') }}"
            endpoint="/api/v1/facilities"
            :columns="$columns"
            :filters="$filters"
            row-label="name"
            :per-page="20"
            search-placeholder="{{ __('master.facilities.table.search') }}"
            empty-title="{{ __('master.facilities.table.empty_title') }}"
        />
    </div>
@endsection
