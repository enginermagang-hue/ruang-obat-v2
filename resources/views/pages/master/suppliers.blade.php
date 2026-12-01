@extends('layouts.app')

@section('title', __('master.suppliers.title'))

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
            ['key' => 'name', 'label' => __('master.suppliers.columns.name'), 'sortable' => true],
            ['key' => 'pbf_license_no', 'label' => __('master.suppliers.columns.pbf_license'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'cdob_cert_no', 'label' => __('master.suppliers.columns.cdob_cert'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'phone', 'label' => __('master.suppliers.columns.phone')],
            ['key' => 'email', 'label' => __('master.suppliers.columns.email'), 'hideOnMobile' => true],
            ['key' => 'is_active', 'label' => __('common.fields.status'), 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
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
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('supplier-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('master.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('master.suppliers.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('master.suppliers.description') }}</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="supplier-form"
                    title="{{ __('master.suppliers.form.title') }}"
                    edit-title="{{ __('master.suppliers.form.edit_title') }}"
                    endpoint="/api/v1/suppliers"
                    endpoint-template="/api/v1/suppliers/:id"
                    success-message="{{ __('master.suppliers.form.success') }}"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-inputs.text name="name" label="{{ __('master.suppliers.form.name') }}" placeholder="PT Kimia Farma Trading" required />
                        </div>
                        <x-inputs.text name="pbf_license_no" label="{{ __('master.suppliers.form.pbf_license') }}" placeholder="PBF/0001/2026" />
                        <x-inputs.text name="cdob_cert_no" label="{{ __('master.suppliers.form.cdob_cert') }}" placeholder="CDOB/0001/2026" />
                        <x-inputs.text name="phone" label="{{ __('master.suppliers.form.phone') }}" placeholder="021-0000000" />
                        <x-inputs.email name="email" label="{{ __('master.suppliers.form.email') }}" placeholder="sales@pbf.co.id" />
                        <div class="sm:col-span-2">
                            <x-inputs.text name="address" label="{{ __('master.suppliers.form.address') }}" placeholder="Jl. Contoh No. 1, Jakarta" />
                        </div>
                        <x-inputs.switch name="is_active" label="{{ __('master.suppliers.form.active') }}" :checked="true" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="{{ __('master.suppliers.table.title') }}"
            description="{{ __('master.suppliers.table.description') }}"
            endpoint="/api/v1/suppliers"
            :columns="$columns"
            :filters="$filters"
            row-label="name"
            :per-page="20"
            search-placeholder="{{ __('master.suppliers.table.search') }}"
            empty-title="{{ __('master.suppliers.table.empty_title') }}"
            empty-message="{{ __('master.suppliers.table.empty_message') }}"
        />
    </div>
@endsection
