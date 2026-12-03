@extends('layouts.app')

@section('title', __('procurement.show.title', ['number' => $order->po_number]))

@section('content')
    @php
        $status = $order->status;
        $canEdit = $canUpdate && $status === 'draft';
        $canSubmit = $canUpdate && $status === 'draft';
        $canCancel = $canUpdate && in_array($status, ['draft', 'submitted', 'approved'], true);
        $canApproveAction = $canApprove && $status === 'submitted';
        $canRejectAction = $canApprove && $status === 'submitted';

        $actions = [];
        $messages = [];

        if ($canSubmit) {
            $actions['submit'] = url("/api/v1/purchase-orders/{$order->getKey()}/submit");
            $messages['submit'] = __('procurement.show.submit_message');
        }

        if ($canApproveAction) {
            $actions['approve'] = url("/api/v1/purchase-orders/{$order->getKey()}/approve");
            $messages['approve'] = __('procurement.show.approve_message');
        }

        if ($canRejectAction) {
            $actions['reject'] = url("/api/v1/purchase-orders/{$order->getKey()}/reject");
            $messages['reject'] = __('procurement.show.reject_message');
        }

        if ($canCancel) {
            $actions['cancel'] = url("/api/v1/purchase-orders/{$order->getKey()}/cancel");
            $messages['cancel'] = __('procurement.show.cancel_message');
        }

        $meta = [
            __('procurement.fields.facility') => $order->facility?->name ?? '—',
            __('procurement.fields.supplier') => $order->supplier?->name ?? '—',
            __('procurement.fields.fund_source') => $order->fundSource?->name ?? '—',
            __('procurement.fields.sp_no') => $order->external_sp_no ?? '—',
            __('procurement.fields.dpa_ref') => $order->dpa_ref ?? '—',
            __('procurement.fields.total') => format_rupiah($order->total_amount),
        ];
    @endphp

    <div
        x-data="poDetail(@js(['endpoints' => $actions, 'messages' => $messages, 'deleteEndpoint' => $canDelete ? url("/api/v1/purchase-orders/{$order->getKey()}") : null, 'listUrl' => url('/purchase-order')]))"
        class="space-y-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('procurement.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('procurement.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($canEdit)
                    <x-button variant="secondary" :href="route('procurement.purchase-orders.edit', $order)">
                        <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                        {{ __('procurement.show.edit') }}
                    </x-button>
                @endif
                <x-button size="sm" variant="secondary" :href="route('documents.po.pdf', $order)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.po.xlsx', $order)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('procurement.purchase-orders.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('procurement.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('procurement.show.doc_title') }}"
            :number="$order->po_number"
            :date="$order->created_at"
            :status="$status"
            status-group="po_status"
            :facility="$order->facility?->name"
            :meta="$meta"
            :qr="false"
        >
            @if ($order->notes)
                <p class="text-sm text-slate-600">{{ $order->notes }}</p>
            @endif
            @if ($order->rejection_note)
                <p class="mt-2 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                    <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                    <span><span class="font-medium">{{ __('procurement.show.rejection_note') }}:</span> {{ $order->rejection_note }}</span>
                </p>
            @endif
        </x-doc-header>

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.show.items_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.show.columns.drug') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('procurement.show.columns.packaging') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.show.columns.qty') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('procurement.show.columns.base') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.show.columns.remaining') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('procurement.show.columns.price') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.show.columns.subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($order->items as $item)
                                    @php($remaining = (float) $item->qty_base - (float) $item->received_base)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $item->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$item->drug?->strength, $item->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 sm:table-cell">{{ $item->packaging?->unit_name ?? __('procurement.show.base_unit') }}</td>
                                        <td class="px-4 py-3 text-right text-sm text-slate-700">{{ format_qty($item->qty_pack) }}</td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 md:table-cell">{{ format_qty($item->qty_base) }}</td>
                                        <td class="px-4 py-3 text-right text-sm {{ $remaining > 0 ? 'text-slate-700' : 'text-emerald-700' }}">
                                            {{ format_qty($remaining) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-right text-sm text-slate-700 sm:table-cell">{{ format_rupiah($item->unit_price) }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-900">{{ format_rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                <tr>
                                    <td colspan="6" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('procurement.show.columns.total') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-slate-900">{{ format_rupiah($order->total_amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.show.receipts_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('procurement.show.receipts_description') }}</p>
                    </div>

                    @if ($order->receipts->isEmpty())
                        <p class="px-5 py-5 text-sm text-slate-500">{{ __('procurement.show.receipts_empty') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($order->receipts as $receipt)
                                <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                    <div>
                                        <p class="font-mono text-xs text-slate-700">{{ $receipt->receipt_number }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $receipt->received_at?->translatedFormat('j M Y') }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm text-slate-700">{{ format_rupiah($receipt->total_amount) }}</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ enum_label('receipt_status', $receipt->status) }}
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('procurement.show.actions_title') }}</h2>

                    @if ($actions === [] && ! $canDelete)
                        <p class="mt-3 text-xs text-slate-500">{{ __('procurement.show.actions_empty') }}</p>
                    @else
                        <div class="mt-3 space-y-2">
                            @if (isset($actions['submit']))
                                <x-button
                                    x-on:click="run('submit')"
                                    x-bind:disabled="loading"
                                    loading-bind="loading"
                                    loading-text="{{ __('common.state.processing') }}"
                                    class="w-full"
                                >
                                    {{ __('procurement.show.submit') }}
                                </x-button>
                            @endif

                            @if (isset($actions['approve']))
                                <template x-if="confirming !== 'approve'">
                                    <x-button x-on:click="ask('approve')" class="w-full">
                                        {{ __('procurement.show.approve') }}
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'approve'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                    <p class="text-xs font-medium text-emerald-900">{{ __('procurement.show.approve_confirm') }}</p>
                                    <div class="mt-2 flex gap-2">
                                        <x-button
                                            size="sm"
                                            x-on:click="run('approve')"
                                            x-bind:disabled="loading"
                                            loading-bind="loading"
                                            loading-text="{{ __('common.state.processing') }}"
                                            class="flex-1"
                                        >
                                            {{ __('procurement.show.approve_yes') }}
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('approve')" class="flex-1">
                                            {{ __('common.actions.cancel') }}
                                        </x-button>
                                    </div>
                                </div>
                            @endif

                            @if (isset($actions['reject']))
                                <template x-if="confirming !== 'reject'">
                                    <x-button variant="danger" x-on:click="ask('reject')" class="w-full">
                                        {{ __('procurement.show.reject') }}
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'reject'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                    <p class="text-xs font-medium text-red-900">{{ __('procurement.show.reject_confirm') }}</p>
                                    <label for="po-reject-reason" class="mt-2 block text-xs text-slate-600">{{ __('procurement.show.reject_reason') }}</label>
                                    <textarea
                                        id="po-reject-reason"
                                        x-model="rejectionReason"
                                        rows="2"
                                        class="mt-1 block w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/25"
                                        placeholder="{{ __('procurement.show.reject_reason_placeholder') }}"
                                    ></textarea>
                                    <div class="mt-2 flex gap-2">
                                        <x-button
                                            size="sm"
                                            variant="danger"
                                            x-on:click="run('reject')"
                                            x-bind:disabled="loading"
                                            loading-bind="loading"
                                            loading-text="{{ __('common.state.processing') }}"
                                            class="flex-1"
                                        >
                                            {{ __('procurement.show.reject_yes') }}
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('reject')" class="flex-1">
                                            {{ __('procurement.show.close') }}
                                        </x-button>
                                    </div>
                                </div>
                            @endif

                            @if (isset($actions['cancel']))
                                <template x-if="confirming !== 'cancel'">
                                    <x-button variant="danger" x-on:click="ask('cancel')" class="w-full">
                                        {{ __('procurement.show.cancel') }}
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'cancel'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                    <p class="text-xs font-medium text-red-900">{{ __('procurement.show.cancel_confirm') }}</p>
                                    <div class="mt-2 flex gap-2">
                                        <x-button
                                            size="sm"
                                            variant="danger"
                                            x-on:click="run('cancel')"
                                            x-bind:disabled="loading"
                                            loading-bind="loading"
                                            loading-text="{{ __('common.state.processing') }}"
                                            class="flex-1"
                                        >
                                            {{ __('procurement.show.cancel_yes') }}
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('cancel')" class="flex-1">
                                            {{ __('procurement.show.close') }}
                                        </x-button>
                                    </div>
                                </div>
                            @endif

                            @if ($canDelete)
                                <template x-if="confirming !== 'delete'">
                                    <x-button variant="danger" x-on:click="ask('delete')" class="w-full">
                                        {{ __('procurement.show.delete_draft') }}
                                    </x-button>
                                </template>
                                <div x-show="confirming === 'delete'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                    <p class="text-xs font-medium text-red-900">{{ __('procurement.show.delete_confirm') }}</p>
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
                                            {{ __('procurement.show.delete_yes') }}
                                        </x-button>
                                        <x-button size="sm" variant="secondary" x-on:click="ask('delete')" class="flex-1">
                                            {{ __('procurement.show.close') }}
                                        </x-button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($isMaker && $status === 'submitted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('procurement.show.sod_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                @if ($budget !== null)
                    <x-pagu-meter
                        :fund-source="$order->fundSource?->name"
                        :year="$order->fundSource === null ? null : $budget->year"
                        :pagu="$budget->pagu"
                        :committed="$budget->committed"
                        :actual="$budget->actual"
                    />
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-5">
                        <p class="text-sm font-medium text-slate-700">{{ __('procurement.show.budget_missing_title') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('procurement.show.budget_missing_message') }}</p>
                    </div>
                @endif

                <x-confirm-approve
                    :maker="$order->creator?->name"
                    :checker="$order->approver?->name"
                    :maker-at="$order->created_at"
                    :checker-at="$order->approved_at"
                    :locked="$isMaker"
                />
            </div>
        </div>
    </div>
@endsection
