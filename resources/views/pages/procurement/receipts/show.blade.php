@extends('layouts.app')

@section('title', __('procurement.receipts.show.title', ['number' => $receipt->receipt_number]))

@section('content')
    @php
        $empty = __('procurement.receipts.show.empty_value');

        $meta = [
            __('procurement.receipts.show.meta.po') => $receipt->purchaseOrder?->po_number ?? $empty,
            __('procurement.receipts.show.meta.invoice') => $receipt->invoice_no ?? $empty,
            __('procurement.receipts.show.meta.received_at') => $receipt->received_at?->translatedFormat('j M Y') ?? $empty,
            __('procurement.fields.supplier') => $receipt->supplier?->name ?? $empty,
            __('procurement.receipts.show.meta.total') => format_rupiah($receipt->total_amount),
        ];

        if ($receipt->status === 'posted') {
            $meta[__('procurement.receipts.show.meta.verified_by')] = $receipt->verifier?->name ?? $empty;
            $meta[__('procurement.receipts.show.meta.verified_at')] = $receipt->verified_at?->translatedFormat('j M Y H:i') ?? $empty;
        }

        if ($receipt->status === 'voided') {
            $meta[__('procurement.receipts.show.voided_by')] = $receipt->voider?->name ?? $empty;
            $meta[__('procurement.receipts.show.voided_at')] = $receipt->voided_at?->translatedFormat('j M Y H:i') ?? $empty;
            $meta[__('procurement.receipts.show.void_reason_label')] = $receipt->void_reason ?? $empty;
        }

        $config = [
            'endpoint' => url("/api/v1/receipts/{$receipt->getKey()}/verify"),
            'voidEndpoint' => $canVoid ? url("/api/v1/receipts/{$receipt->getKey()}/void") : null,
            'deleteEndpoint' => $canDelete ? url("/api/v1/receipts/{$receipt->getKey()}") : null,
            'listUrl' => url('/penerimaan'),
            'damagedCount' => $damagedCount,
        ];
    @endphp

    <div x-data="receiptDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('procurement.receipts.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('procurement.receipts.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('procurement.receipts.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('procurement.receipts.show.doc_title') }}"
            :number="$receipt->receipt_number"
            :date="$receipt->received_at"
            :status="$receipt->status"
            status-group="receipt_status"
            :facility="$receipt->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.receipts.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.receipts.show.items_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.receipts.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.receipts.show.columns.batch') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('procurement.receipts.show.columns.expired') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('procurement.receipts.show.columns.qty_pack') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.receipts.show.columns.qty_base') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 lg:table-cell">{{ __('procurement.receipts.show.columns.fund_source') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('procurement.receipts.show.columns.price') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('procurement.receipts.show.columns.condition') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.receipts.show.columns.subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($receipt->items as $item)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $item->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$item->drug?->strength, $item->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item->batch_no }}</td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 sm:table-cell">{{ $item->expired_date?->format('Y-m') }}</td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 md:table-cell">{{ format_qty($item->qty_pack) }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-900">{{ format_qty($item->qty_base) }}</td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 lg:table-cell">{{ $item->fundSource?->name ?? $empty }}</td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 sm:table-cell">{{ format_rupiah($item->unit_price) }}</td>
                                        <td class="hidden px-4 py-3 text-sm md:table-cell">
                                            <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $item->condition === 'damaged' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                {{ enum_label('receipt_condition', $item->condition) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-900">{{ format_rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                <tr>
                                    <td colspan="8" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.receipts.show.columns.total') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-slate-900">{{ format_rupiah($receipt->total_amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.receipts.show.actions_title') }}</h2>

                    @if ($canVerify)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'verify'">
                                <x-button x-on:click="ask()" class="w-full">
                                    {{ __('procurement.receipts.show.verify') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'verify'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('procurement.receipts.show.verify_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="run()"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('procurement.receipts.show.verify_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask()" class="flex-1">
                                        {{ __('procurement.receipts.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canDelete)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'delete'">
                                <x-button variant="danger" x-on:click="askDelete()" class="w-full">
                                    {{ __('procurement.receipts.show.delete_draft') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'delete'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('procurement.receipts.show.delete_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        variant="danger"
                                        x-on:click="destroy()"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('procurement.receipts.show.delete_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="askDelete()" class="flex-1">
                                        {{ __('procurement.receipts.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canVoid)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'void'">
                                <x-button variant="danger" x-on:click="askVoid()" class="w-full">
                                    {{ __('procurement.receipts.show.void') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'void'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('procurement.receipts.show.void_confirm') }}</p>
                                <label for="receipt-void-reason" class="mt-2 block text-xs text-slate-600">{{ __('procurement.receipts.show.void_reason') }}</label>
                                <textarea
                                    id="receipt-void-reason"
                                    x-model="voidReason"
                                    rows="2"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/25"
                                    placeholder="{{ __('procurement.receipts.show.void_reason_placeholder') }}"
                                ></textarea>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        variant="danger"
                                        x-on:click="runVoid()"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('procurement.receipts.show.void_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="askVoid()" class="flex-1">
                                        {{ __('procurement.receipts.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canVerify && ! $canDelete && ! $canVoid)
                        <p class="mt-3 text-xs text-slate-500">
                            @if ($receipt->status === 'voided')
                                {{ __('procurement.receipts.show.voided_note') }}
                            @elseif ($receipt->status === 'posted')
                                {{ __('procurement.receipts.show.posted_note') }}
                            @else
                                {{ __('procurement.receipts.show.actions_empty') }}
                            @endif
                        </p>
                    @endif

                    @if ($isMaker && $receipt->status === 'draft')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('procurement.receipts.show.sod_note') }}
                        </p>
                    @endif

                    @if ($damagedCount > 0 && $receipt->status === 'posted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                            {{ __('procurement.receipts.show.damaged_note', ['count' => $damagedCount]) }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                <x-confirm-approve
                    :maker="$receipt->creator?->name"
                    :checker="$receipt->verifier?->name"
                    :maker-at="$receipt->created_at"
                    :checker-at="$receipt->verified_at"
                    :locked="$isMaker && $receipt->status === 'draft'"
                />
            </div>
        </div>
    </div>
@endsection
