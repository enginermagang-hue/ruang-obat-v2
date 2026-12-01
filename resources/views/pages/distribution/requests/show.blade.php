@extends('layouts.app')

@section('title', __('distribution.requests.show.title', ['number' => $stockRequest->request_number]))

@section('content')
    @php
        $empty = __('distribution.requests.show.empty_value');

        $meta = [
            __('distribution.requests.show.meta.parent') => $stockRequest->parentFacility?->name ?? $empty,
            __('distribution.requests.show.meta.fund_source') => $stockRequest->fundSource?->name ?? $empty,
            __('distribution.requests.show.meta.type') => enum_label('request_type', $stockRequest->request_type),
            __('distribution.requests.show.meta.period') => $stockRequest->period?->translatedFormat('F Y') ?? $empty,
            __('distribution.requests.show.meta.maker') => $stockRequest->creator?->name ?? $empty,
            __('distribution.requests.show.meta.approver') => $stockRequest->approver?->name ?? $empty,
        ];

        $endpoints = [];
        if ($canSubmit) {
            $endpoints['submit'] = url("/api/v1/stock-requests/{$stockRequest->getKey()}/submit");
        }
        if ($canApprove) {
            $endpoints['approve'] = url("/api/v1/stock-requests/{$stockRequest->getKey()}/approve");
            $endpoints['reject'] = url("/api/v1/stock-requests/{$stockRequest->getKey()}/reject");
        }

        $config = [
            'endpoints' => $endpoints,
            'deleteEndpoint' => $canDelete ? url("/api/v1/stock-requests/{$stockRequest->getKey()}") : null,
            'listUrl' => url('/permintaan'),
        ];
    @endphp

    <div x-data="requestDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.requests.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($canUpdate)
                    <x-button size="sm" variant="secondary" :href="route('distribution.requests.edit', $stockRequest)">
                        <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                        {{ __('distribution.requests.show.edit') }}
                    </x-button>
                @endif

                <x-button size="sm" variant="secondary" :href="route('distribution.requests.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('distribution.requests.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('distribution.requests.show.doc_title') }}"
            :number="$stockRequest->request_number"
            :date="$stockRequest->period"
            :status="$stockRequest->status"
            status-group="request_status"
            :facility="$stockRequest->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.requests.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.requests.show.items_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.requests.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.requests.show.columns.qty_requested') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('distribution.requests.show.columns.qty_approved') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('distribution.requests.show.columns.notes') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($stockRequest->items as $item)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $item->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$item->drug?->strength, $item->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                            {{ format_qty($item->qty_requested_base) }}
                                            <span class="text-xs text-slate-500">{{ $item->drug?->ucum_unit }}</span>
                                        </td>
                                        <td class="hidden px-4 py-3 text-right text-sm tabular-nums text-slate-700 sm:table-cell">
                                            {{ $item->qty_approved_base === null ? $empty : format_qty($item->qty_approved_base) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 md:table-cell">{{ $item->notes ?? $empty }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.requests.show.actions_title') }}</h2>

                    @if ($canSubmit)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'submit'">
                                <x-button x-on:click="ask('submit')" class="w-full">
                                    {{ __('distribution.requests.show.submit') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'submit'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('distribution.requests.show.submit_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="run('submit')"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('distribution.requests.show.submit_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('submit')" class="flex-1">
                                        {{ __('distribution.requests.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canApprove)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'approve'">
                                <x-button x-on:click="ask('approve')" class="w-full">
                                    {{ __('distribution.requests.show.approve') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'approve'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('distribution.requests.show.approve_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="run('approve')"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('distribution.requests.show.approve_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('approve')" class="flex-1">
                                        {{ __('distribution.requests.show.close') }}
                                    </x-button>
                                </div>
                            </div>

                            <template x-if="confirming !== 'reject'">
                                <x-button variant="danger" x-on:click="ask('reject')" class="w-full">
                                    {{ __('distribution.requests.show.reject') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'reject'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('distribution.requests.show.reject_confirm') }}</p>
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
                                        {{ __('distribution.requests.show.reject_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('reject')" class="flex-1">
                                        {{ __('distribution.requests.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canDelete)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'delete'">
                                <x-button variant="danger" x-on:click="ask('delete')" class="w-full">
                                    {{ __('distribution.requests.show.delete_draft') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'delete'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('distribution.requests.show.delete_confirm') }}</p>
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
                                        {{ __('distribution.requests.show.delete_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('delete')" class="flex-1">
                                        {{ __('distribution.requests.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canSubmit && ! $canApprove && ! $canDelete)
                        <p class="mt-3 text-xs text-slate-500">
                            @if ($stockRequest->status === 'draft')
                                {{ __('distribution.requests.show.draft_note') }}
                            @elseif ($stockRequest->status === 'rejected')
                                {{ __('distribution.requests.show.rejected_note') }}
                            @elseif ($stockRequest->status === 'shipped')
                                {{ __('distribution.requests.show.shipped_note') }}
                            @elseif ($stockRequest->status === 'received')
                                {{ __('distribution.requests.show.received_note') }}
                            @else
                                {{ __('distribution.requests.show.actions_empty') }}
                            @endif
                        </p>
                    @endif

                    @if ($isMaker && $stockRequest->status === 'submitted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('distribution.requests.show.sod_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                <x-confirm-approve
                    :maker="$stockRequest->creator?->name"
                    :checker="$stockRequest->approver?->name"
                    :maker-at="$stockRequest->created_at"
                    :checker-at="$stockRequest->updated_at"
                    :locked="$isMaker && $stockRequest->status === 'submitted'"
                />
            </div>
        </div>
    </div>
@endsection
