@extends('layouts.app')

@section('title', __('master.suppliers.title'))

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
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('master.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('master.suppliers.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('master.suppliers.description') }}</p>
            </div>

            <div class="flex min-w-0 flex-wrap items-center gap-2">
                @if ($canImport)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button
                            variant="ghost"
                            :href="route('master.suppliers.template')"
                        >
                            <x-slot:icon><x-icon name="download" class="size-4" /></x-slot:icon>
                            {{ __('master.suppliers.import.template') }}
                        </x-button>

                        <x-button
                            variant="secondary"
                            x-on:click="window.Alpine.$data(document.getElementById('supplier-import')).openDialog()"
                        >
                            <x-slot:icon><x-icon name="upload" class="size-4" /></x-slot:icon>
                            {{ __('master.suppliers.import.trigger') }}
                        </x-button>
                    </div>
                @endif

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
        </div>

        @if ($canImport)
            <div
                id="supplier-import"
                x-data="supplierImport({ endpoint: '/api/v1/suppliers/import' })"
                class="hs-overlay hidden fixed inset-0 z-[95] overflow-y-auto"
                role="dialog"
                tabindex="-1"
                aria-labelledby="supplier-import-label"
            >
                <div class="hs-overlay-open:opacity-100 hs-overlay-open:duration-200 flex min-h-full items-center justify-center p-4 opacity-0 transition-all">
                    <div class="pointer-events-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                            <div>
                                <h2 id="supplier-import-label" class="text-base font-semibold text-slate-900">{{ __('master.suppliers.import.title') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500">{{ __('master.suppliers.import.description') }}</p>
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
                                    <label for="supplier-import-file" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('master.suppliers.import.file') }}</label>
                                    <input
                                        id="supplier-import-file"
                                        type="file"
                                        accept=".xlsx,.xls,.csv"
                                        x-on:change="choose($event)"
                                        class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm file:me-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2"
                                    >
                                    <p class="mt-1.5 text-xs text-slate-500">{{ __('master.suppliers.import.hint') }}</p>
                                </div>

                                <p class="text-xs text-slate-500">
                                    {{ __('master.suppliers.import.download_prompt') }}
                                    <a href="{{ route('master.suppliers.template') }}" class="font-semibold text-emerald-700 underline-offset-2 hover:underline">{{ __('master.suppliers.import.download_template') }}</a>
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
                                    {{ __('master.suppliers.import.submit') }}
                                </x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <x-data-table
            endpoint="/api/v1/suppliers"
            :columns="$columns"
            :filters="$filters"
            row-label="name"
            :per-page="20"
            search-placeholder="{{ __('master.suppliers.table.search') }}"
            empty-title="{{ __('master.suppliers.table.empty_title') }}"
            empty-message="{{ __('master.suppliers.table.empty_message') }}"
        >
            <x-slot:toolbar>
                @if ($canExport)
                    <a
                        :href="(() => {
                            const params = new URLSearchParams();
                            if (q.trim() !== '') { params.set('q', q.trim()); }
                            if (filterValues.is_active !== '') { params.set('is_active', filterValues.is_active); }
                            const query = params.toString();
                            return '/supplier/export' + (query === '' ? '' : '?' + query);
                        })()"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-safe:duration-150"
                    >
                        <x-icon name="download" class="size-4" />
                        {{ __('master.suppliers.export') }}
                    </a>
                @endif
            </x-slot:toolbar>
        </x-data-table>
    </div>
@endsection
