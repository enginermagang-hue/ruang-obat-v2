@extends('layouts.app')

@section('title', __('stock.show.title'))

@section('content')
    <div x-data="stockLotDetail({{ $lotId }})" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('stock.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('stock.show.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('stock.show.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('stock.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('stock.show.back') }}
            </x-button>
        </div>

        <div x-show="loading" class="space-y-4" aria-busy="true">
            <div class="h-28 animate-pulse rounded-xl bg-slate-100"></div>
            <div class="h-64 animate-pulse rounded-xl bg-slate-100"></div>
        </div>

        <div x-show="!loading && error" x-cloak>
            <x-feedback type="error" title="{{ __('stock.show.load_failed') }}">
                <span x-text="error"></span>
                <x-button size="sm" variant="secondary" x-on:click="load()" class="mt-2">
                    <x-slot:icon><x-icon name="refresh" class="size-3.5" /></x-slot:icon>
                    {{ __('stock.show.retry') }}
                </x-button>
            </x-feedback>
        </div>

        <div x-show="!loading && !error && lot" x-cloak class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold tracking-tight text-slate-900" x-text="lot?.drug?.generic_name ?? '—'"></h2>
                        <p class="mt-1 text-sm text-slate-500">
                            <span x-text="[lot?.drug?.strength, lot?.drug?.dosage_form, lot?.drug?.ucum_unit].filter(Boolean).join(' · ') || '—'"></span>
                            <span class="mx-1 text-slate-300">|</span>
                            {{ __('stock.show.kfa') }} <span class="font-mono text-xs" x-text="lot?.drug?.kfa_poak_code ?? '—'"></span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            <span x-text="lot?.facility?.name ?? '—'"></span>
                            <span class="mx-1 text-slate-300">·</span>
                            {{ __('stock.show.fund_source') }} <span class="font-medium" x-text="lot?.fund_source?.name ?? '—'"></span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                            :class="stateTone(lot?.state)"
                            x-text="stateLabel(lot?.state)"
                        ></span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                            :class="edTone(lot?.expired_date)"
                            x-text="edLabel(lot?.expired_date)"
                        ></span>
                    </div>
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.show.batch') }}</dt>
                        <dd class="mt-1 font-mono text-sm font-medium text-slate-900" x-text="lot?.batch_no ?? '—'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.show.expired') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900" x-text="date(lot?.expired_date)"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.show.balance') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">
                            <span x-text="qty(lot?.qty_on_hand_base)"></span>
                            <span class="text-xs text-slate-500" x-text="lot?.drug?.ucum_unit ?? ''"></span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('stock.show.stock_value') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900" x-text="money(lot?.stock_value)"></dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs text-slate-400">
                    {{ __('stock.show.last_movement') }}
                    <span class="font-medium text-slate-500" x-text='lot?.last_movement_at ? dateTime(lot.last_movement_at) : {{ Js::from(__('stock.show.no_movement')) }}'></span>
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('stock.show.ledger_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('stock.show.ledger_description') }}</p>
                </div>

                <div x-show="ledger.length === 0" x-cloak class="p-5">
                    <x-feedback variant="empty" title="{{ __('stock.show.empty_ledger_title') }}" message="{{ __('stock.show.empty_ledger_message') }}" />
                </div>

                <div x-show="ledger.length > 0" x-cloak class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/70">
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.show.columns.time') }}</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.show.columns.document') }}</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.show.columns.in') }}</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.show.columns.out') }}</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('stock.show.columns.balance') }}</th>
                                <th scope="col" class="hidden px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('stock.show.columns.officer') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="entry in ledger" :key="entry.id">
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500" x-text="dateTime(entry.created_at)"></td>
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        <span class="font-medium" x-text="docLabel(entry.doc_type)"></span>
                                        <span class="block font-mono text-[11px] text-slate-500" x-text="entry.doc_number"></span>
                                        <span class="block text-[11px] text-slate-400" x-show="entry.reason" x-text="entry.reason"></span>
                                    </td>
                                    <td class="px-5 py-3 text-right text-sm text-emerald-700" x-text="Number(entry.qty_in_base) > 0 ? qty(entry.qty_in_base) : '—'"></td>
                                    <td class="px-5 py-3 text-right text-sm text-red-600" x-text="Number(entry.qty_out_base) > 0 ? qty(entry.qty_out_base) : '—'"></td>
                                    <td class="px-5 py-3 text-right text-sm font-medium text-slate-900" x-text="qty(entry.balance_after_base)"></td>
                                    <td class="hidden px-5 py-3 text-xs text-slate-500 sm:table-cell" x-text="entry.created_by ?? '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
