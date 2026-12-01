@extends('layouts.app')

@section('title', __('master.fund_sources.title'))

@section('content')
    @php
        $fundSourceActions = [];

        if ($canManage) {
            $fundSourceActions[] = ['action' => 'edit-fund-source', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDeleteFundSource) {
            $fundSourceActions[] = ['action' => 'delete', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $fundSourceColumns = [
            ['key' => 'code', 'label' => __('common.fields.code'), 'format' => 'mono', 'sortable' => true],
            ['key' => 'name', 'label' => __('master.fund_sources.columns.fund_source'), 'sortable' => true],
            ['key' => 'owner_type', 'label' => __('master.fund_sources.columns.owner'), 'format' => 'enum', 'enum' => 'fund_source_owner'],
            ['key' => 'tipe_penyaluran', 'label' => __('master.fund_sources.columns.channel'), 'format' => 'enum', 'enum' => 'fund_source_channel'],
            ['key' => 'is_active', 'label' => __('common.fields.status'), 'format' => 'boolean', 'align' => 'center'],
        ];

        if ($fundSourceActions !== []) {
            $fundSourceColumns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $fundSourceActions];
        }

        $budgetActions = [];

        if ($canManageBudget) {
            $budgetActions[] = ['action' => 'edit-budget', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDeleteBudget) {
            $budgetActions[] = ['action' => 'delete', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $budgetColumns = [
            ['key' => 'year', 'label' => __('master.fund_sources.columns.year'), 'sortable' => true],
            ['key' => 'facility.name', 'label' => __('common.fields.facility')],
            ['key' => 'fund_source.name', 'label' => __('master.fund_sources.columns.fund_source')],
            ['key' => 'pagu', 'label' => __('master.fund_sources.columns.pagu'), 'format' => 'currency', 'align' => 'right', 'sortable' => true],
            ['key' => 'committed', 'label' => __('master.fund_sources.columns.committed'), 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
            ['key' => 'actual', 'label' => __('master.fund_sources.columns.actual'), 'format' => 'currency', 'align' => 'right', 'hideOnMobile' => true],
        ];

        if ($budgetActions !== []) {
            $budgetColumns[] = ['key' => 'actions', 'label' => __('common.fields.actions'), 'format' => 'actions', 'align' => 'right', 'actions' => $budgetActions];
        }

        $ownerOptions = ['' => __('master.fund_sources.owner_placeholder')] + __('enums.fund_source_owner');
        $channelOptions = __('enums.fund_source_channel');
        $facilityOptions = $facilities->mapWithKeys(fn ($facility): array => [$facility->id => $facility->code.' — '.$facility->name])->all();
        $fundSourceOptions = $fundSources->mapWithKeys(fn ($fundSource): array => [$fundSource->id => $fundSource->code.' — '.$fundSource->name])->all();
    @endphp

    <div
        class="space-y-6"
        x-on:table-action.window="
            const detail = $event.detail;
            if (detail.action === 'edit-fund-source') window.Alpine.$data(document.getElementById('fund-source-form-root')).openFor(detail.row);
            if (detail.action === 'edit-budget') window.Alpine.$data(document.getElementById('budget-form-root')).openFor(detail.row);
        "
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('master.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('master.fund_sources.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('master.fund_sources.description') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManage)
                    <x-form-async
                        id="fund-source-form"
                        title="{{ __('master.fund_sources.form.title') }}"
                        edit-title="{{ __('master.fund_sources.form.edit_title') }}"
                        endpoint="/api/v1/fund-sources"
                        endpoint-template="/api/v1/fund-sources/:id"
                        trigger="{{ __('master.fund_sources.form.trigger') }}"
                        success-message="{{ __('master.fund_sources.form.success') }}"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-inputs.text name="code" label="{{ __('master.fund_sources.form.code') }}" placeholder="DAK" required />
                            <x-inputs.text name="name" label="{{ __('master.fund_sources.form.name') }}" placeholder="DAK Fisik" required />
                            <x-inputs.select name="owner_type" label="{{ __('master.fund_sources.form.owner') }}" :options="$ownerOptions" :search="false" required />
                            <x-inputs.select name="tipe_penyaluran" label="{{ __('master.fund_sources.form.channel') }}" :options="$channelOptions" :search="false" required />
                            <x-inputs.switch name="is_active" label="{{ __('master.fund_sources.form.active') }}" :checked="true" />
                        </div>
                    </x-form-async>
                @endif

                @if ($canManageBudget)
                    <x-form-async
                        id="budget-form"
                        title="{{ __('master.fund_sources.budget_form.title') }}"
                        edit-title="{{ __('master.fund_sources.budget_form.edit_title') }}"
                        description="{{ __('master.fund_sources.budget_form.description') }}"
                        endpoint="/api/v1/budgets"
                        endpoint-template="/api/v1/budgets/:id"
                        trigger="{{ __('master.fund_sources.budget_form.trigger') }}"
                        trigger-variant="secondary"
                        success-message="{{ __('master.fund_sources.budget_form.success') }}"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-inputs.number name="year" label="{{ __('master.fund_sources.budget_form.year') }}" :min="2000" :max="2100" :value="now()->year" required />
                            <x-inputs.rupiah name="pagu" label="{{ __('master.fund_sources.budget_form.pagu') }}" required />
                            <div class="sm:col-span-2">
                                <x-inputs.select name="fund_source_id" label="{{ __('master.fund_sources.budget_form.fund_source') }}" :options="$fundSourceOptions" required />
                            </div>
                            <div class="sm:col-span-2">
                                <x-inputs.select name="facility_id" label="{{ __('master.fund_sources.budget_form.facility') }}" :options="$facilityOptions" required />
                            </div>
                        </div>
                    </x-form-async>
                @endif
            </div>
        </div>

        @if ($pagus !== [])
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($pagus as $budget)
                    <x-pagu-meter
                        :fund-source="$budget['fund_source']"
                        :year="$budget['year']"
                        :pagu="$budget['pagu']"
                        :committed="$budget['committed']"
                        :actual="$budget['actual']"
                    />
                @endforeach
            </div>
        @endif

        <x-data-table
            title="{{ __('master.fund_sources.tables.fund_source_title') }}"
            description="{{ __('master.fund_sources.tables.fund_source_description') }}"
            endpoint="/api/v1/fund-sources"
            :columns="$fundSourceColumns"
            row-label="name"
            :per-page="20"
            search-placeholder="{{ __('master.fund_sources.tables.fund_source_search') }}"
            empty-title="{{ __('master.fund_sources.tables.fund_source_empty') }}"
        />

        <x-data-table
            title="{{ __('master.fund_sources.tables.budget_title') }}"
            description="{{ __('master.fund_sources.tables.budget_description') }}"
            endpoint="/api/v1/budgets"
            :columns="$budgetColumns"
            row-label="year"
            :per-page="20"
            search-placeholder="{{ __('master.fund_sources.tables.budget_search') }}"
            empty-title="{{ __('master.fund_sources.tables.budget_empty_title') }}"
            empty-message="{{ __('master.fund_sources.tables.budget_empty_message') }}"
        />
    </div>
@endsection
