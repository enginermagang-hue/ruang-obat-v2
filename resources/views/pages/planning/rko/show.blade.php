@extends('layouts.app')

@section('title', __('planning.rko.show.title', ['year' => $rko->year]))

@section('content')
    @php
        $empty = __('planning.rko.show.empty_value');

        $meta = [
            __('planning.rko.show.meta.facility') => $rko->facility?->name ?? $empty,
            __('planning.rko.show.meta.year') => (string) $rko->year,
            __('planning.rko.show.meta.channel') => enum_label('source_channel', $rko->source_channel),
            __('planning.rko.show.meta.maker') => $rko->creator?->name ?? $empty,
            __('planning.rko.show.meta.verifier') => $rko->verifiedBy?->name ?? $empty,
        ];

        $endpoints = [];
        if ($canSubmit) {
            $endpoints['submit'] = url("/api/v1/rkos/{$rko->getKey()}/submit");
        }
        if ($canVerify) {
            $endpoints['verify'] = url("/api/v1/rkos/{$rko->getKey()}/verify");
            $endpoints['reject'] = url("/api/v1/rkos/{$rko->getKey()}/reject");
        }
        if ($canSend) {
            $endpoints['send'] = url("/api/v1/rkos/{$rko->getKey()}/send");
        }

        $config = [
            'endpoints' => $endpoints,
        ];

        $totalNeed = $rko->lines->sum(fn ($line): float => (float) $line->need_base);
    @endphp

    <div x-data="rkoDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.rko.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('documents.rko.pdf', $rko)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.rko.xlsx', $rko)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('planning.rko.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('planning.rko.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('planning.rko.show.doc_title') }}"
            :number="'RKO-'.str_pad((string) $rko->getKey(), 5, '0', STR_PAD_LEFT)"
            :date="$rko->created_at"
            :status="$rko->status"
            status-group="rko_status"
            :facility="$rko->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.rko.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('planning.rko.show.items_description') }}</p>
                    </div>

                    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-[11px] text-slate-500">
                        {{ __('planning.rko.show.formula') }}
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.rko.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.rko.show.columns.avg_usage') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('planning.rko.show.columns.stock_end') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.rko.show.columns.need') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('planning.rko.show.columns.justification') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rko->lines as $line)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <span class="font-medium text-slate-900">{{ $line->drug?->generic_name }}</span>
                                            <span class="block text-xs text-slate-500">
                                                {{ collect([$line->drug?->strength, $line->drug?->dosage_form])->filter()->join(' · ') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm tabular-nums text-slate-700">{{ format_qty($line->avg_usage_12m) }}</td>
                                        <td class="hidden px-4 py-3 text-right text-sm tabular-nums text-slate-700 sm:table-cell">{{ format_qty($line->stock_end_base) }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-semibold tabular-nums text-slate-900">{{ format_qty($line->need_base) }}</td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 md:table-cell">{{ $line->justification ?? $empty }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                <tr>
                                    <td colspan="4" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('planning.rko.show.columns.total') }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold tabular-nums text-slate-900">{{ format_qty($totalNeed) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.rko.show.actions_title') }}</h2>

                    @if ($canSubmit)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'submit'">
                                <x-button x-on:click="ask('submit')" class="w-full">
                                    {{ __('planning.rko.show.submit') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'submit'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('planning.rko.show.submit_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button size="sm" x-on:click="run('submit')" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('common.state.processing') }}" class="flex-1">
                                        {{ __('planning.rko.show.submit_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('submit')" class="flex-1">
                                        {{ __('planning.rko.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canVerify)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'verify'">
                                <x-button x-on:click="ask('verify')" class="w-full">
                                    {{ __('planning.rko.show.verify') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'verify'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('planning.rko.show.verify_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button size="sm" x-on:click="run('verify')" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('common.state.processing') }}" class="flex-1">
                                        {{ __('planning.rko.show.verify_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('verify')" class="flex-1">
                                        {{ __('planning.rko.show.close') }}
                                    </x-button>
                                </div>
                            </div>

                            <template x-if="confirming !== 'reject'">
                                <x-button variant="danger" x-on:click="ask('reject')" class="w-full">
                                    {{ __('planning.rko.show.reject') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'reject'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('planning.rko.show.reject_confirm') }}</p>
                                <div class="mt-2">
                                    <label for="rejection-note" class="mb-1 block text-[11px] font-medium text-red-900">{{ __('planning.rko.show.rejection_note') }}</label>
                                    <textarea
                                        id="rejection-note"
                                        x-model="reason"
                                        rows="2"
                                        placeholder="{{ __('planning.rko.show.rejection_placeholder') }}"
                                        class="block w-full rounded-lg border border-red-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/25"
                                    ></textarea>
                                </div>
                                <div class="mt-2 flex gap-2">
                                    <x-button size="sm" variant="danger" x-on:click="run('reject')" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('common.state.processing') }}" class="flex-1">
                                        {{ __('planning.rko.show.reject_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('reject')" class="flex-1">
                                        {{ __('planning.rko.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canSend)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'send'">
                                <x-button x-on:click="ask('send')" class="w-full">
                                    {{ __('planning.rko.show.send') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'send'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('planning.rko.show.send_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button size="sm" x-on:click="run('send')" x-bind:disabled="loading" loading-bind="loading" loading-text="{{ __('common.state.processing') }}" class="flex-1">
                                        {{ __('planning.rko.show.send_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('send')" class="flex-1">
                                        {{ __('planning.rko.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canSubmit && ! $canVerify && ! $canSend)
                        <p class="mt-3 text-xs text-slate-500">
                            @if ($rko->status === 'draft')
                                {{ __('planning.rko.show.draft_note') }}
                            @elseif ($rko->status === 'submitted')
                                {{ __('planning.rko.show.submitted_note') }}
                            @elseif ($rko->status === 'verified')
                                {{ __('planning.rko.show.verified_note') }}
                            @elseif ($rko->status === 'sent')
                                {{ __('planning.rko.show.sent_note') }}
                            @elseif ($rko->status === 'rejected')
                                {{ __('planning.rko.show.rejected_note') }}
                            @else
                                {{ __('planning.rko.show.actions_empty') }}
                            @endif
                        </p>
                    @endif

                    @if ($rko->rejection_note !== null)
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
                            <span>{{ $rko->rejection_note }}</span>
                        </p>
                    @endif

                    @if ($isMaker && $rko->status === 'submitted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('planning.rko.show.sod_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>
            </div>
        </div>
    </div>
@endsection
