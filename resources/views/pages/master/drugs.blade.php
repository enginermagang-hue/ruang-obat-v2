@extends('layouts.app')

@section('title', __('master.drugs.title'))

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
            ['key' => 'generic_name', 'label' => __('master.drugs.columns.generic_name'), 'sortable' => true],
            ['key' => 'kfa_poak_code', 'label' => __('master.drugs.columns.kfa_poak'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'strength', 'label' => __('master.drugs.columns.strength'), 'hideOnMobile' => true],
            ['key' => 'dosage_form', 'label' => __('master.drugs.columns.dosage_form')],
            ['key' => 'category', 'label' => __('master.drugs.columns.category'), 'hideOnMobile' => true],
            ['key' => 'min_stock_base', 'label' => __('master.drugs.columns.min_stock'), 'format' => 'qty', 'align' => 'right'],
            ['key' => 'is_active', 'label' => __('common.fields.status'), 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($actions !== []) {
            $columns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $actions];
        }

        $filters = [
            [
                'key' => 'category',
                'label' => __('master.drugs.columns.category'),
                'type' => 'combobox',
                'placeholder' => __('master.drugs.filters.category_all'),
                'options' => collect($categories)
                    ->map(fn (string $category): array => ['value' => $category, 'label' => $category])
                    ->all(),
                'wrapperClass' => 'w-full sm:w-64',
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

        $abcOptions = ['' => '—', 'A' => 'A', 'B' => 'B', 'C' => 'C'];
        $venOptions = [
            '' => '—',
            'V' => __('master.drugs.form.ven.vital'),
            'E' => __('master.drugs.form.ven.essential'),
            'N' => __('master.drugs.form.ven.non_essential'),
        ];
    @endphp

    <div
        class="space-y-6"
        @if ($canManage)
            x-on:table-action.window="if ($event.detail.action === 'edit') window.Alpine.$data(document.getElementById('drug-form-root')).openFor($event.detail.row)"
        @endif
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('master.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('master.drugs.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('master.drugs.description') }}</p>
            </div>

            @if ($canManage)
                <x-form-async
                    id="drug-form"
                    title="{{ __('master.drugs.form.title') }}"
                    edit-title="{{ __('master.drugs.form.edit_title') }}"
                    description="{{ __('master.drugs.form.description') }}"
                    endpoint="/api/v1/drugs"
                    endpoint-template="/api/v1/drugs/:id"
                    edit-method="put"
                    max-width="max-w-2xl"
                    success-message="{{ __('master.drugs.form.success') }}"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-inputs.text name="generic_name" label="{{ __('master.drugs.form.generic_name') }}" placeholder="Parasetamol" required />
                        </div>
                        <x-inputs.text name="brand_name" label="{{ __('master.drugs.form.brand_name') }}" placeholder="Sanmol" />
                        <x-inputs.text name="strength" label="{{ __('master.drugs.form.strength') }}" placeholder="500 mg" />
                        <x-inputs.text name="dosage_form" label="{{ __('master.drugs.form.dosage_form') }}" placeholder="TABLET" required />
                        <x-inputs.text name="category" label="{{ __('master.drugs.form.category') }}" placeholder="Analgesik" required />
                        <x-inputs.text name="ucum_unit" label="{{ __('master.drugs.form.base_unit') }}" placeholder="TAB" />
                        <x-inputs.number name="min_stock_base" label="{{ __('master.drugs.form.min_stock') }}" :min="0" :step="1" value="0" />
                        <x-inputs.text name="kfa_poak_code" label="KFA POAK" placeholder="93000001" />
                        <x-inputs.text name="kfa_bza_code" label="KFA BZA" placeholder="91000001" />
                        <x-inputs.text name="kfa_pov_code" label="KFA POV" placeholder="92000001" />
                        <x-inputs.text name="kfa_poa_code" label="KFA POA" placeholder="93000000" />
                        <x-inputs.select name="abc_class" label="{{ __('master.drugs.form.abc_class') }}" :options="$abcOptions" :search="false" />
                        <x-inputs.select name="ven_class" label="{{ __('master.drugs.form.ven_class') }}" :options="$venOptions" :search="false" />
                        <x-inputs.number name="near_ed_months" label="{{ __('master.drugs.form.near_ed_months') }}" :min="1" :max="24" value="6" />
                        <x-inputs.switch name="is_active" label="{{ __('master.drugs.form.active') }}" :checked="true" />
                        <x-inputs.switch name="is_lasa" label="{{ __('master.drugs.form.lasa') }}" />
                        <x-inputs.switch name="is_high_alert" label="{{ __('master.drugs.form.high_alert') }}" />
                        <x-inputs.switch name="is_narcotic" label="{{ __('master.drugs.form.narcotic') }}" />
                        <x-inputs.switch name="is_vaccine" label="{{ __('master.drugs.form.vaccine') }}" />
                    </div>
                </x-form-async>
            @endif
        </div>

        <x-data-table
            title="{{ __('master.drugs.table.title') }}"
            description="{{ __('master.drugs.table.description') }}"
            endpoint="/api/v1/drugs"
            :columns="$columns"
            :filters="$filters"
            row-label="generic_name"
            :per-page="20"
            search-placeholder="{{ __('master.drugs.table.search') }}"
            empty-title="{{ __('master.drugs.table.empty_title') }}"
            empty-message="{{ __('master.drugs.table.empty_message') }}"
        />
    </div>
@endsection
