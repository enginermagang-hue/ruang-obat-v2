@extends('layouts.app')

@section('title', __('planning.lplpo.show.title', ['period' => $report->period_month?->translatedFormat('F Y')]))

@section('content')
    @php
        $empty = __('planning.lplpo.show.empty_value');

        $meta = [
            __('planning.lplpo.show.meta.facility') => $report->facility?->name ?? $empty,
            __('planning.lplpo.show.meta.period') => $report->period_month?->translatedFormat('F Y') ?? $empty,
            __('planning.lplpo.show.meta.type') => enum_label('period_type', $report->period_type),
            __('planning.lplpo.show.meta.maker') => $report->generator?->name ?? $empty,
            __('planning.lplpo.show.meta.approver') => $report->approver?->name ?? $empty,
        ];

        $endpoints = [];
        if ($canSubmit) {
            $endpoints['submit'] = url("/api/v1/lplpo-reports/{$report->getKey()}/submit");
        }
        if ($canApprove) {
            $endpoints['approve'] = url("/api/v1/lplpo-reports/{$report->getKey()}/approve");
        }

        $config = [
            'endpoints' => $endpoints,
        ];
    @endphp

    <div x-data="lplpoDetail(@js($config))" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('planning.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('planning.lplpo.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('documents.lplpo.pdf', $report)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.lplpo.xlsx', $report)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('planning.lplpo.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('planning.lplpo.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('planning.lplpo.show.doc_title') }}"
            :number="'LPLPO-'.str_pad((string) $report->getKey(), 5, '0', STR_PAD_LEFT)"
            :date="$report->period_month"
            :status="$report->status"
            status-group="lplpo_status"
            :facility="$report->facility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <x-lplpo-sheet
                    :facility="$report->facility?->name"
                    :period="$report->period_month"
                    :period-type="$report->period_type"
                    :status="$report->status"
                    :lines="$report->lines->toArray()"
                    :sub-units="$report->subUnits->toArray()"
                    :show-granted="$showGranted"
                    :granted-editable="$canApprove"
                />
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('planning.lplpo.show.actions_title') }}</h2>

                    @if ($canSubmit)
                        <div class="mt-3 space-y-2">
                            <template x-if="confirming !== 'submit'">
                                <x-button x-on:click="ask('submit')" class="w-full">
                                    {{ __('planning.lplpo.show.submit') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'submit'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('planning.lplpo.show.submit_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="submitReport()"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('planning.lplpo.show.submit_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('submit')" class="flex-1">
                                        {{ __('planning.lplpo.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($canApprove)
                        <div class="mt-3 space-y-2">
                            <p class="text-xs text-slate-500">{{ __('planning.lplpo.show.granted_note') }}</p>

                            <template x-if="confirming !== 'approve'">
                                <x-button x-on:click="ask('approve')" class="w-full">
                                    {{ __('planning.lplpo.show.approve') }}
                                </x-button>
                            </template>
                            <div x-show="confirming === 'approve'" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-medium text-emerald-900">{{ __('planning.lplpo.show.approve_confirm') }}</p>
                                <div class="mt-2 flex gap-2">
                                    <x-button
                                        size="sm"
                                        x-on:click="approve()"
                                        x-bind:disabled="loading"
                                        loading-bind="loading"
                                        loading-text="{{ __('common.state.processing') }}"
                                        class="flex-1"
                                    >
                                        {{ __('planning.lplpo.show.approve_yes') }}
                                    </x-button>
                                    <x-button size="sm" variant="secondary" x-on:click="ask('approve')" class="flex-1">
                                        {{ __('planning.lplpo.show.close') }}
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! $canSubmit && ! $canApprove)
                        <p class="mt-3 text-xs text-slate-500">
                            @if ($report->status === 'draft')
                                {{ __('planning.lplpo.show.draft_note') }}
                            @elseif ($report->status === 'submitted')
                                {{ __('planning.lplpo.show.submitted_note') }}
                            @elseif ($report->status === 'approved')
                                {{ __('planning.lplpo.show.approved_note') }}
                            @else
                                {{ __('planning.lplpo.show.actions_empty') }}
                            @endif
                        </p>
                    @endif

                    @if ($isMaker && $report->status === 'submitted')
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-amber-500" />
                            {{ __('planning.lplpo.show.sod_note') }}
                        </p>
                    @endif

                    <p x-show="message" x-cloak class="mt-3 text-xs text-red-600" x-text="message"></p>
                </div>

                <x-confirm-approve
                    :maker="$report->generator?->name"
                    :checker="$report->approver?->name"
                    :maker-at="$report->created_at"
                    :checker-at="$report->updated_at"
                    :locked="$isMaker && $report->status === 'submitted'"
                />
            </div>
        </div>
    </div>
@endsection
