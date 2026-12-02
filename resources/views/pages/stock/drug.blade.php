@extends('layouts.app')

@section('title', __('stock.drug.title'))

@section('content')
    <div x-data="stockDrugDetail({{ $drugId }})" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('stock.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900" x-text="drug?.generic_name ?? '—'"></h1>
                <p class="mt-1 text-sm text-slate-500">
                    <span x-text="subtitle"></span>
                    <span class="mx-1 text-slate-300">|</span>
                    {{ __('stock.drug.kfa') }} <span class="font-mono text-xs" x-text="drug?.kfa_poak_code ?? '—'"></span>
                </p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('stock.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('stock.drug.back') }}
            </x-button>
        </div>

        <div x-show="loading" class="space-y-4" aria-busy="true">
            <div class="h-28 animate-pulse rounded-xl bg-slate-100"></div>
            <div class="h-64 animate-pulse rounded-xl bg-slate-100"></div>
        </div>

        <div x-show="!loading && error" x-cloak>
            <x-feedback type="error" title="{{ __('stock.drug.load_failed') }}">
                <span x-text="error"></span>
                <x-button size="sm" variant="secondary" x-on:click="load()" class="mt-2">
                    <x-slot:icon><x-icon name="refresh" class="size-3.5" /></x-slot:icon>
                    {{ __('stock.drug.retry') }}
                </x-button>
            </x-feedback>
        </div>

        <div x-show="!loading && !error" x-cloak class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold tracking-tight text-slate-900" x-text="drug?.generic_name ?? '—'"></h2>
                        <p class="mt-1 text-sm text-slate-500" x-text="subtitle"></p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/15"
                        x-show="totals?.below_minimum"
                        x-cloak
                    >{{ __('stock.drug.below_minimum') }}</span>
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.drug.batch_count') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900" x-text="qty(totals?.batch_count)"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.drug.total_qty') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">
                            <span x-text="qty(totals?.total_qty_base)"></span>
                            <span class="text-xs text-slate-500" x-text="drug?.ucum_unit ?? ''"></span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.drug.stock_value') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900" x-text="money(totals?.total_value)"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.drug.min_stock') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">
                            <span x-text="qty(totals?.min_stock_base)"></span>
                            <span class="text-xs text-slate-500" x-text="drug?.ucum_unit ?? ''"></span>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('stock.drug.lots_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('stock.drug.lots_description') }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-slate-400">
                                <x-icon name="search" class="size-4" />
                            </span>
                            <input
                                type="search"
                                x-model.debounce.200ms="query"
                                placeholder="{{ __('stock.drug.search_batch') }}"
                                aria-label="{{ __('stock.drug.search_batch') }}"
                                class="block w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/25"
                            >
                        </div>

                        @if ($canFilterFacility)
                            <x-inputs.select
                                id="stock-drug-facility"
                                :aria-label="__('common.fields.facility')"
                                :placeholder="__('stock.index.filters.all_facility')"
                                :search="true"
                                wrapper-class="w-full sm:w-56"
                                x-model="facilityId"
                                :config="[
                                    'apiUrl' => '/api/v1/facilities',
                                    'apiQuery' => 'is_active=1&sort=name&direction=asc',
                                    'apiSearchQueryKey' => 'q',
                                    'searchPlaceholder' => __('stock.index.filters.search_facility'),
                                    'apiDataPart' => 'data',
                                    'apiTotalPath' => 'meta.total',
                                    'apiFieldsMap' => [
                                        'id' => 'id',
                                        'val' => 'id',
                                        'title' => 'name',
                                        'page' => 'page',
                                        'limit' => 'per_page',
                                    ],
                                    'apiLoadMore' => [
                                        'perPage' => 20,
                                        'scrollThreshold' => 80,
                                    ],
                                    'dropdownClasses' => 'z-[110] max-h-72 w-80 overflow-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg',
                                ]"
                            />
                        @endif
                    </div>
                </div>

                <div x-show="filteredLots.length === 0" x-cloak class="p-5">
                    <x-feedback variant="empty" title="{{ __('stock.drug.empty_title') }}" message="{{ __('stock.drug.empty_message') }}" />
                </div>

                <div x-show="filteredLots.length > 0" x-cloak class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.drug.columns.batch') }}</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.drug.columns.ed') }}</th>
                                <th scope="col" class="hidden px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('stock.drug.columns.facility') }}</th>
                                <th scope="col" class="hidden px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 lg:table-cell">{{ __('stock.drug.columns.fund_source') }}</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.drug.columns.state') }}</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.drug.columns.balance') }}</th>
                                <th scope="col" class="hidden px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 lg:table-cell">{{ __('stock.drug.columns.value') }}</th>
                                <th scope="col" class="hidden px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 xl:table-cell">{{ __('stock.drug.columns.last_movement') }}</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('common.fields.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="lot in pagedLots" :key="lot.id">
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-700" x-text="lot.batch_no"></td>
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset" :class="edTone(lot.expired_date)" x-text="edLabel(lot.expired_date)"></span>
                                    </td>
                                    <td class="hidden px-5 py-3 text-sm text-slate-700 md:table-cell" x-text="lot.facility?.name ?? '—'"></td>
                                    <td class="hidden px-5 py-3 text-sm text-slate-700 lg:table-cell" x-text="lot.fund_source?.name ?? '—'"></td>
                                    <td class="px-5 py-3 text-center">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset" :class="stateTone(lot.state)" x-text="stateLabel(lot.state)"></span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-medium text-slate-900" x-text="qty(lot.qty_on_hand_base)"></td>
                                    <td class="hidden whitespace-nowrap px-5 py-3 text-right text-sm text-slate-700 lg:table-cell" x-text="money(lot.stock_value)"></td>
                                    <td class="hidden whitespace-nowrap px-5 py-3 text-xs text-slate-500 xl:table-cell" x-text='lot.last_movement_at ? dateTime(lot.last_movement_at) : {{ Js::from(__('stock.show.no_movement')) }}'></td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <a :href="'/stok/' + lot.id" class="rounded-md px-2 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50">{{ __('stock.drug.columns.history') }}</a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between" x-show="!loading && !error && total > 0" x-cloak>
                    <p class="text-xs text-slate-500">
                        {{ __('components.table.showing') }} <span class="font-medium text-slate-700" x-text="from"></span>–<span class="font-medium text-slate-700" x-text="to"></span>
                        {{ __('components.table.of') }} <span class="font-medium text-slate-700" x-text="total"></span> {{ __('components.table.entries') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-2">
                            <label for="stock-drug-per-page" class="text-xs text-slate-500">{{ __('components.table.rows_per_page') }}</label>
                            <x-inputs.select
                                id="stock-drug-per-page"
                                :aria-label="__('components.table.rows_per_page')"
                                :selected="'10'"
                                :options="[
                                    ['value' => '10', 'label' => '10'],
                                    ['value' => '20', 'label' => '20'],
                                    ['value' => '50', 'label' => '50'],
                                ]"
                                size="sm"
                                wrapper-class="w-20"
                                x-model="perPage"
                            />
                        </div>

                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                x-on:click="setPage(page - 1)"
                                :disabled="page <= 1"
                                class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                aria-label="{{ __('components.table.previous_page') }}"
                            >
                                <x-icon name="chevron-down" class="size-4 rotate-90" />
                            </button>

                            <template x-for="pageNumber in pages" :key="pageNumber">
                                <button
                                    type="button"
                                    x-on:click="setPage(pageNumber)"
                                    x-text="pageNumber"
                                    :class="pageNumber === page ? 'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-600/20' : 'text-slate-600 hover:bg-slate-100'"
                                    class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-medium transition"
                                ></button>
                            </template>

                            <button
                                type="button"
                                x-on:click="setPage(page + 1)"
                                :disabled="page >= lastPage"
                                class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                aria-label="{{ __('components.table.next_page') }}"
                            >
                                <x-icon name="chevron-down" class="size-4 -rotate-90" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
