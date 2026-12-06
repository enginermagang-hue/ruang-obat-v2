@extends('layouts.app')

@section('title', __('master.drugs.title'))

@section('content')
    @php
        $actions = [];

        if ($canManage) {
            $actions[] = ['action' => 'edit', 'icon' => 'pencil', 'label' => __('common.actions.edit'), 'variant' => 'primary'];
        }

        if ($canDelete) {
            $actions[] = ['action' => 'delete', 'icon' => 'trash', 'label' => __('common.actions.delete'), 'variant' => 'danger'];
        }

        $columns = [
            ['key' => 'generic_name', 'label' => __('master.drugs.columns.generic_name'), 'sortable' => true],
            ['key' => 'kfa_poak_code', 'label' => __('master.drugs.columns.kfa_poak'), 'format' => 'mono', 'hideOnMobile' => true],
            ['key' => 'strength', 'label' => __('master.drugs.columns.strength'), 'hideOnMobile' => true],
            ['key' => 'dosage_form', 'label' => __('master.drugs.columns.dosage_form')],
            ['key' => 'category', 'label' => __('master.drugs.columns.category'), 'hideOnMobile' => true],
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

            <div class="flex min-w-0 flex-wrap items-center gap-2">
                @if ($canImport)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button
                            variant="ghost"
                            :href="route('master.drugs.template')"
                        >
                            <x-slot:icon><x-icon name="download" class="size-4" /></x-slot:icon>
                            {{ __('master.drugs.import.template') }}
                        </x-button>

                        <x-button
                            variant="secondary"
                            x-on:click="window.Alpine.$data(document.getElementById('drug-import')).openDialog()"
                        >
                            <x-slot:icon><x-icon name="upload" class="size-4" /></x-slot:icon>
                            {{ __('master.drugs.import.trigger') }}
                        </x-button>
                    </div>
                @endif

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
        </div>

        @if ($canImport)
            <div
                id="drug-import"
                x-data="drugImport({ endpoint: '/api/v1/drugs/import' })"
                class="hs-overlay hidden fixed inset-0 z-[95] overflow-y-auto"
                role="dialog"
                tabindex="-1"
                aria-labelledby="drug-import-label"
            >
                <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-center justify-center p-4 opacity-0 transition-all">
                    <div class="pointer-events-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                            <div>
                                <h2 id="drug-import-label" class="text-base font-semibold text-slate-900">{{ __('master.drugs.import.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('master.drugs.import.description') }}</p>
                            </div>
                            <button
                                type="button"
                                x-on:click="closeDialog()"
                                class="-m-1 inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="{{ __('components.form.close') }}"
                            >
                                <x-icon name="close" class="size-5" />
                            </button>
                        </div>

                        <form x-on:submit.prevent="submit" novalidate>
                            @csrf

                            <div class="space-y-4 p-5">
                                <div>
                                    <label for="drug-import-file" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('master.drugs.import.file') }}</label>
                                    <input
                                        id="drug-import-file"
                                        type="file"
                                        accept=".xlsx,.xls,.csv"
                                        x-on:change="choose($event)"
                                        class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm file:me-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2"
                                    >
                                    <p class="mt-1.5 text-xs text-slate-500">{{ __('master.drugs.import.hint') }}</p>
                                </div>

                                <p class="text-xs text-slate-500">
                                    {{ __('master.drugs.import.download_prompt') }}
                                    <a href="{{ route('master.drugs.template') }}" class="font-semibold text-emerald-700 underline-offset-2 hover:underline">{{ __('master.drugs.import.download_template') }}</a>
                                </p>

                                <div x-show="message" x-cloak class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">
                                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                                    <span x-text="message"></span>
                                </div>

                                <template x-if="summary">
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                                        <p x-text="summaryText"></p>

                                        <template x-if="errors.length > 0">
                                            <ul class="mt-2 max-h-48 space-y-1 overflow-y-auto text-xs text-red-700">
                                                <template x-for="(error, index) in errors" :key="index">
                                                    <li x-text="formatError(error)"></li>
                                                </template>
                                            </ul>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 px-5 py-3">
                                <x-button type="button" variant="secondary" x-on:click="closeDialog()">{{ __('common.actions.cancel') }}</x-button>

                                <x-button type="submit" :loading-bind="'loading'" x-bind:disabled="loading">
                                    {{ __('master.drugs.import.submit') }}
                                </x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <x-data-table
            endpoint="/api/v1/drugs"
            :columns="$columns"
            :filters="$filters"
            row-label="generic_name"
            :per-page="20"
            search-placeholder="{{ __('master.drugs.table.search') }}"
            empty-title="{{ __('master.drugs.table.empty_title') }}"
            empty-message="{{ __('master.drugs.table.empty_message') }}"
        >
            <x-slot:toolbar>
                @if ($canExport)
                    <a
                        :href="(() => {
                            const params = new URLSearchParams();
                            if (q.trim() !== '') { params.set('q', q.trim()); }
                            if (filterValues.category !== '') { params.set('category', filterValues.category); }
                            if (filterValues.is_active !== '') { params.set('is_active', filterValues.is_active); }
                            const query = params.toString();
                            return '/obat/export' + (query === '' ? '' : '?' + query);
                        })()"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-safe:duration-150"
                    >
                        <x-icon name="download" class="size-4" />
                        {{ __('master.drugs.export') }}
                    </a>
                @endif
            </x-slot:toolbar>
        </x-data-table>
    </div>
@endsection
