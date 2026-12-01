@extends('layouts.app')

@section('title', __('distribution.sbbk.show.title', ['number' => $distribution->sbbk_number]))

@section('content')
    @php
        $empty = __('distribution.sbbk.show.empty_value');

        $meta = [
            __('distribution.sbbk.show.meta.from') => $distribution->fromFacility?->name ?? $empty,
            __('distribution.sbbk.show.meta.to') => $distribution->toFacility?->name ?? $empty,
            __('distribution.sbbk.show.meta.fund_source') => $distribution->fundSource?->name ?? $empty,
            __('distribution.sbbk.show.meta.request') => $distribution->request?->request_number ?? $empty,
            __('distribution.sbbk.show.meta.issued_by') => $distribution->issuer?->name ?? $empty,
            __('distribution.sbbk.show.meta.issued_at') => $distribution->issued_at?->translatedFormat('j M Y H:i') ?? $empty,
            __('distribution.sbbk.show.meta.value') => format_rupiah($distribution->total_value),
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.sbbk.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('documents.sbbk.pdf', $distribution)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.sbbk.xlsx', $distribution)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('distribution.sbbk.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('distribution.sbbk.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('distribution.sbbk.show.doc_title') }}"
            :number="$distribution->sbbk_number"
            :date="$distribution->issued_at"
            :status="$distribution->status"
            status-group="distribution_status"
            :facility="$distribution->fromFacility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.sbbk.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.sbbk.show.items_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.sbbk.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.sbbk.show.columns.batch') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('distribution.sbbk.show.columns.expired') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.sbbk.show.columns.qty') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('distribution.sbbk.show.columns.received') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('distribution.sbbk.show.columns.price') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.sbbk.show.columns.subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($distribution->items as $item)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $item->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$item->drug?->strength, $item->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item->batch_no }}</td>
                                        <td class="hidden px-4 py-3 sm:table-cell">
                                            <x-badge-ed :ed-date="$item->expired_date" />
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                            {{ format_qty($item->qty_issued_base) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-right text-sm tabular-nums text-slate-700 md:table-cell">
                                            {{ $item->qty_received_base === null ? $empty : format_qty($item->qty_received_base) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-right text-sm tabular-nums text-slate-700 sm:table-cell">
                                            {{ format_rupiah($item->unit_cost) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                            {{ format_rupiah((float) $item->qty_issued_base * (float) $item->unit_cost) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                <tr>
                                    <td colspan="6" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.sbbk.show.columns.total') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold tabular-nums text-slate-900">{{ format_rupiah($distribution->total_value) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.sbbk.show.actions_title') }}</h2>

                    @if ($canReceive)
                        <div class="mt-3 space-y-2">
                            <x-button :href="route('distribution.bast.create', ['distribution' => $distribution->getKey()])" class="w-full">
                                <x-slot:icon><x-icon name="inbox" class="size-4" /></x-slot:icon>
                                {{ __('distribution.sbbk.show.receive') }}
                            </x-button>
                            <p class="text-xs text-slate-500">{{ __('distribution.sbbk.show.receive_hint') }}</p>
                        </div>
                    @elseif ($bast !== null)
                        <div class="mt-3 space-y-2">
                            <x-button variant="secondary" :href="route('distribution.bast.show', $bast)" class="w-full">
                                <x-slot:icon><x-icon name="clipboard" class="size-4" /></x-slot:icon>
                                {{ __('distribution.sbbk.show.open_bast') }}
                            </x-button>
                            <p class="text-xs text-slate-500">{{ __('distribution.sbbk.show.receive_done_hint') }}</p>
                        </div>
                    @else
                        <p class="mt-3 text-xs text-slate-500">
                            {{ $distribution->status === 'in_transit' ? __('distribution.sbbk.show.waiting_note') : __('distribution.sbbk.show.received_note') }}
                        </p>
                    @endif

                    @if ($distribution->status === 'in_transit' && $distribution->issued_at !== null)
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('distribution.sbbk.show.transit_note', [
                                'date' => $distribution->issued_at->translatedFormat('j M Y'),
                                'days' => $distribution->inTransit?->days_in_transit ?? 0,
                            ]) }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
