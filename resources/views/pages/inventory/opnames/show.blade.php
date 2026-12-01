@extends('layouts.app')

@section('title', __('inventory.opnames.show.title', ['id' => $opname->getKey()]))

@section('content')
    @php
        $empty = __('inventory.opnames.show.empty_value');

        $meta = [
            __('inventory.opnames.show.meta.facility') => $opname->facility?->name ?? $empty,
            __('inventory.opnames.show.meta.period') => $opname->period?->translatedFormat('F Y') ?? $empty,
            __('inventory.opnames.show.meta.maker') => $opname->creator?->name ?? $empty,
            __('inventory.opnames.show.meta.approver') => $opname->approver?->name ?? $empty,
        ];

        if ($opname->approved_at !== null) {
            $meta[__('inventory.opnames.show.meta.approved_at')] = $opname->approved_at->translatedFormat('j M Y H:i');
        }

        $lines = $opname->lines->map(fn ($line): array => [
            'id' => (int) $line->getKey(),
            'drug' => collect([
                $line->stockLot?->drug?->generic_name,
                $line->stockLot?->drug?->strength,
                $line->stockLot?->drug?->dosage_form,
            ])->filter()->join(' · '),
            'batch_no' => $line->stockLot?->batch_no,
            'expired_date' => $line->stockLot?->expired_date?->toDateString(),
            'system' => (float) $line->system_qty_base,
            'physical' => (float) $line->physical_qty_base,
            'reason' => $line->reason,
            'unit' => $line->stockLot?->drug?->ucum_unit,
        ])->values()->all();

        $endpoints = [];
        if ($canSubmit) {
            $endpoints['submit'] = url("/api/v1/stock-opnames/{$opname->getKey()}/submit");
        }
        if ($canApprove) {
            $endpoints['approve'] = url("/api/v1/stock-opnames/{$opname->getKey()}/approve");
            $endpoints['reject'] = url("/api/v1/stock-opnames/{$opname->getKey()}/reject");
        }

        $config = [
            'endpoints' => $endpoints,
            'deleteEndpoint' => $canDelete ? url("/api/v1/stock-opnames/{$opname->getKey()}") : null,
            'listUrl' => url('/opname'),
            'messages' => [
                'approve' => __('inventory.opnames.show.approve'),
                'reject' => __('inventory.opnames.show.reject'),
            ],
        ];

        $photoLines = $opname->lines->filter(fn ($line): bool => $line->photo_path !== null);
    @endphp

    <div x-data="opnameDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('inventory.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('inventory.opnames.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('documents.opname.pdf', $opname)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.opname.xlsx', $opname)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                @if ($canEdit)
                    <x-button size="sm" variant="secondary" :href="route('inventory.opnames.edit', $opname)">
                        <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                        {{ __('inventory.opnames.show.edit') }}
                    </x-button>
                @endif
                <x-button size="sm" variant="secondary" :href="route('inventory.opnames.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('inventory.opnames.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('inventory.opnames.show.doc_title') }}"
            :number="'OPN-'.str_pad((string) $opname->getKey(), 6, '0', STR_PAD_LEFT)"
            :date="$opname->period"
            :status="$opname->status"
            status-group="opname_status"
            :facility="$opname->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <x-opname-form
                    :lines="$lines"
                    :facility="$opname->facility?->name"
                    :facility-id="$opname->facility_id"
                    :period="$opname->period"
                    :status="$opname->status"
                    readonly
                    :with-photo="false"
                />
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.opnames.show.actions_title') }}</h2>

                    @if ($canSubmit)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'submit'">
                                <x-button x-on:click="ask('submit')" class="w-full">
                                    {{ __('inventory.opnames.show.submit') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'submit'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('inventory.opnames.show.submit_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="run('submit')"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('inventory.opnames.show.submit_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('submit')" class="flex-1">
                                        {{ __('inventory.opnames.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canApprove)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'approve'">
                                <x-button x-on:click="ask('approve')" class="w-full">
                                    {{ __('inventory.opnames.show.approve') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'approve'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('inventory.opnames.show.approve_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="run('approve')"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('inventory.opnames.show.approve_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('approve')" class="flex-1">
                                        {{ __('inventory.opnames.show.close') }}
                                    </x-button>
                                </div>
                            </div>

                            <template x-if="confirming !== 'reject'">
                                <x-button variant="danger" x-on:click="ask('reject')" class="w-full">
                                    {{ __('inventory.opnames.show.reject') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'reject'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('inventory.opnames.show.reject_confirm') }}</p>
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
                                        {{ __('inventory.opnames.show.reject_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('reject')" class="flex-1">
                                        {{ __('inventory.opnames.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canDelete)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'delete'">
                                <x-button variant="danger" x-on:click="ask('delete')" class="w-full">
                                    {{ __('inventory.opnames.show.delete_draft') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'delete'" x-cloak class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="text-xs font-medium text-red-900">{{ __('inventory.opnames.show.delete_confirm') }}</p>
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
                                        {{ __('inventory.opnames.show.delete_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('delete')" class="flex-1">
                                        {{ __('inventory.opnames.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canSubmit && ! $canApprove && ! $canDelete)
                        <p class="mt-3 text-xs text-slate-500">
                            @if ($opname->status === 'draft')
                                {{ __('inventory.opnames.show.draft_note') }}
                            @elseif ($opname->status === 'pending')
                                {{ __('inventory.opnames.show.pending_note') }}
                            @elseif ($opname->status === 'approved')
                                {{ __('inventory.opnames.show.approved_note') }}
                            @elseif ($opname->status === 'rejected')
                                {{ __('inventory.opnames.show.rejected_note') }}
                            @else
                                {{ __('inventory.opnames.show.actions_empty') }}
                            @endif
                        </p>
                    @endif

                    @if ($isMaker && $opname->status === 'pending')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('inventory.opnames.show.sod_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('inventory.opnames.show.photo_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('inventory.opnames.show.photo_description') }}</p>

                    @if ($photoLines->isEmpty())
                        <p class="mt-3 text-xs text-slate-500">{{ __('inventory.opnames.show.no_photo') }}</p>
                    @else
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($photoLines as $line)
                                <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                                    <span class="min-w-0 truncate text-xs text-slate-600">
                                        {{ $line->stockLot?->batch_no }} · {{ format_qty($line->physical_qty_base) }}
                                    </span>
                                    <a
                                        href="{{ url('/api/v1/stock-opnames/'.$opname->getKey().'/lines/'.$line->getKey().'/photo') }}"
                                        class="shrink-0 rounded-md bg-white px-2 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/15 hover:bg-emerald-50"
                                    >
                                        {{ __('inventory.opnames.show.photo_link') }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
