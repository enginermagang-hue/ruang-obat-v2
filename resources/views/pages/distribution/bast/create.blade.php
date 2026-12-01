@extends('layouts.app')

@section('title', __('distribution.bast.create.title'))

@section('content')
    @php
        $candidateOptions = $candidates->map(fn ($distribution): array => [
            'value' => (int) $distribution->getKey(),
            'label' => collect([
                $distribution->sbbk_number,
                $distribution->fromFacility?->name,
                $distribution->toFacility?->name,
                $distribution->issued_at?->translatedFormat('j M Y'),
            ])->filter()->join(' · '),
        ])->values()->all();

        $selectedData = null;
        $selectedItems = [];

        if ($selected !== null) {
            $selected->loadMissing(['items.drug', 'fromFacility', 'toFacility', 'fundSource']);

            $selectedData = [
                'id' => (int) $selected->getKey(),
                'number' => $selected->sbbk_number,
                'from' => $selected->fromFacility?->name,
                'to' => $selected->toFacility?->name,
                'status' => $selected->status,
                'fund_source' => $selected->fundSource?->name,
                'issued_at' => $selected->issued_at?->toDateString(),
            ];

            $selectedItems = $selected->items->map(fn ($item): array => [
                'id' => (int) $item->getKey(),
                'drug' => collect([
                    $item->drug?->generic_name,
                    $item->drug?->strength,
                    $item->drug?->dosage_form,
                ])->filter()->join(' · '),
                'batch_no' => $item->batch_no,
                'expired_date' => $item->expired_date?->toDateString(),
                'qty_issued_base' => (float) $item->qty_issued_base,
                'unit' => $item->drug?->ucum_unit,
            ])->values()->all();
        }
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.bast.create.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('distribution.bast.create.description') }}</p>
            </div>
            <x-button size="sm" variant="secondary" :href="route('distribution.bast.index')">
                <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                {{ __('distribution.bast.create.back') }}
            </x-button>
        </div>

        @if ($selected === null)
            @if ($candidates->isEmpty())
                <x-feedback
                    variant="empty"
                    title="{{ __('distribution.bast.create.empty_title') }}"
                    message="{{ __('distribution.bast.create.empty_message') }}"
                />
            @else
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.bast.create.choose_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.bast.create.choose_description') }}</p>
                    </div>

                    <form method="GET" action="{{ route('distribution.bast.create') }}" class="space-y-4 p-5">
                        <x-inputs.select
                            name="distribution"
                            label="{{ __('distribution.bast.create.choose_label') }}"
                            :options="$candidateOptions"
                            :search="count($candidateOptions) >= 10"
                        />

                        <div class="flex justify-end">
                            <x-button type="submit">
                                {{ __('distribution.bast.create.choose_submit') }}
                            </x-button>
                        </div>
                    </form>
                </div>
            @endif
        @else
            <x-receive-check
                :distribution="$selectedData"
                :items="$selectedItems"
                :action="url('/api/v1/bast')"
                :redirect="url('/bast/:id')"
            />
        @endif
    </div>
@endsection
