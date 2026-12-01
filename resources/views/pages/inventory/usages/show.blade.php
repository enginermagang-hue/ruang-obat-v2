@extends('layouts.app')

@section('title', __('inventory.usages.show.title', ['id' => $usage->getKey()]))

@section('content')
    @php
        $empty = __('inventory.usages.show.empty_value');

        $meta = [
            __('inventory.usages.show.meta.facility') => $usage->facility?->name ?? $empty,
            __('inventory.usages.show.meta.activity') => enum_label('usage_activity', $usage->activity_type),
            __('inventory.usages.show.meta.used_at') => $usage->used_at?->translatedFormat('j M Y') ?? $empty,
            __('inventory.usages.show.meta.fund_source') => $usage->fundSource?->name ?? $empty,
            __('inventory.usages.show.meta.creator') => $usage->creator?->name ?? $empty,
        ];

        if ($usage->voided_at !== null) {
            $meta[__('inventory.usages.show.voided_by')] = $usage->voider?->name ?? $empty;
            $meta[__('inventory.usages.show.voided_at')] = $usage->voided_at->translatedFormat('j M Y H:i');
        }

        $config = [
            'endpoint' => $canVoid ? url("/api/v1/usages/{$usage->getKey()}/void") : null,
        ];
    @endphp

    <div x-data="usageDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('inventory.usages.show.heading') }}</h1>
            </div>
            <x-button size="sm" variant="secondary" :href="route('inventory.usages.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('inventory.usages.show.back') }}
            </x-button>
        </div>

        <x-doc-header
            title="{{ __('inventory.usages.show.doc_title') }}"
            :number="'USG-'.str_pad((string) $usage->getKey(), 6, '0', STR_PAD_LEFT)"
            :date="$usage->used_at"
            :facility="$usage->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        @if ($usage->voided_at !== null)
            <div class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                <div>
                    <p class="font-medium">{{ __('inventory.usages.show.voided_note') }}</p>
                    <p class="mt-0.5 text-xs">{{ __('inventory.usages.show.void_reason_label') }}: {{ $usage->void_reason ?? $empty }}</p>
                </div>
            </div>
        @endif

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.usages.show.batch_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('inventory.usages.show.batch_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('inventory.usages.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('inventory.usages.show.columns.batch') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('inventory.usages.show.columns.expired') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('inventory.usages.show.columns.qty') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 text-sm text-slate-700">
                                        <span class="font-medium text-slate-900">{{ $usage->drug?->generic_name }}</span>
                                        <span class="block text-xs text-slate-500">
                                            {{ collect([$usage->drug?->strength, $usage->drug?->dosage_form])->filter()->join(' · ') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $usage->stockLot?->batch_no ?? $empty }}</td>
                                    <td class="hidden px-4 py-3 sm:table-cell">
                                        <x-badge-ed :ed-date="$usage->stockLot?->expired_date" />
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                        {{ format_qty($usage->qty_base) }}
                                        <span class="text-xs text-slate-500">{{ $usage->unit_label ?? $usage->drug?->ucum_unit }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.usages.show.actions_title') }}</h2>

                    @if ($canVoid)
                        <div class="mt-3 space-y-2">
                            <template x-if="!confirming">
                                <x-button variant="danger" x-on:click="ask()" class="w-full">
                                    {{ __('inventory.usages.show.void') }}
                                </x-button>
                            </template>

                            <div x-show="confirming" x-cloak class="space-y-3 rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('inventory.usages.show.void_confirm') }}</p>

                                <div>
                                    <label for="void-reason" class="mb-1.5 block text-xs font-medium text-red-900">{{ __('inventory.usages.show.void_reason') }}</label>
                                    <textarea
                                        id="void-reason"
                                        x-model="reason"
                                        rows="2"
                                        placeholder="{{ __('inventory.usages.show.void_reason_placeholder') }}"
                                        class="block w-full rounded-lg border border-red-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/25"
                                    ></textarea>
                                </div>

                                <div class="flex gap-2">
                                    <x-button
                                        size="sm"
                                        variant="danger"
                                        x-on:click="runVoid()"
                                        x-bind:disabled="!canSubmit"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('inventory.usages.show.void_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask()" class="flex-1">
                                        {{ __('inventory.usages.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-xs text-slate-500">{{ __('inventory.usages.show.actions_empty') }}</p>
                    @endif

                    <p class="mt-3 flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-slate-400" />
                        {{ __('inventory.usages.show.immutable_note') }}
                    </p>

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>
            </div>
        </div>
    </div>
@endsection
