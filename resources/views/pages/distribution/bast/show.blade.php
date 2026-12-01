@extends('layouts.app')

@section('title', __('distribution.bast.show.title', ['number' => $bast->bast_number]))

@section('content')
    @php
        $empty = __('distribution.bast.show.empty_value');
        $distribution = $bast->distribution;
        $discrepancies = $bast->discrepancies->keyBy('distribution_item_id');

        $meta = [
            __('distribution.bast.show.meta.sbbk') => $distribution?->sbbk_number ?? $empty,
            __('distribution.bast.show.meta.from') => $distribution?->fromFacility?->name ?? $empty,
            __('distribution.bast.show.meta.to') => $distribution?->toFacility?->name ?? $empty,
            __('distribution.bast.show.meta.received_by') => $bast->receiver?->name ?? $empty,
            __('distribution.bast.show.meta.received_at') => $bast->received_at?->translatedFormat('j M Y H:i') ?? $empty,
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('distribution.eyebrow') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ __('distribution.bast.show.heading') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button size="sm" variant="secondary" :href="route('documents.bast.pdf', $bast)">
                    <x-slot:icon><x-icon name="printer" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.pdf') }}
                </x-button>
                <x-button size="sm" variant="secondary" :href="route('documents.bast.xlsx', $bast)">
                    <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                    {{ __('export.buttons.xlsx') }}
                </x-button>
                @if ($distribution !== null)
                    <x-button size="sm" variant="secondary" :href="route('distribution.sbbk.show', $distribution)">
                        <x-slot:icon><x-icon name="truck" class="size-4" /></x-slot:icon>
                        {{ __('distribution.bast.show.open_sbbk') }}
                    </x-button>
                @endif
                <x-button size="sm" variant="secondary" :href="route('distribution.bast.index')">
                    <x-slot:icon><x-icon name="chevron-down" class="size-4 rotate-90" /></x-slot:icon>
                    {{ __('distribution.bast.show.back') }}
                </x-button>
            </div>
        </div>

        <x-doc-header
            title="{{ __('distribution.bast.show.doc_title') }}"
            :number="$bast->bast_number"
            :date="$bast->received_at"
            :status="$distribution?->status"
            status-group="distribution_status"
            :facility="$distribution?->toFacility?->name"
            :meta="$meta"
            :qr="false"
        />

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.bast.show.items_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.bast.show.items_description') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/70">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.bast.show.columns.drug') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.bast.show.columns.batch') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sm:table-cell">{{ __('distribution.bast.show.columns.expired') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('distribution.bast.show.columns.issued') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.bast.show.columns.received') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.bast.show.columns.difference') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 md:table-cell">{{ __('distribution.bast.show.columns.reason') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($distribution?->items ?? [] as $item)
                                    @php
                                        $discrepancy = $discrepancies->get($item->getKey());
                                        $received = $item->qty_received_base === null ? null : (float) $item->qty_received_base;
                                        $difference = $received === null ? null : max(0, (float) $item->qty_issued_base - $received);
                                    @endphp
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
                                        <td class="hidden px-4 py-3 text-right text-sm tabular-nums text-slate-700 md:table-cell">
                                            {{ format_qty($item->qty_issued_base) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-slate-900">
                                            {{ $received === null ? $empty : format_qty($received) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm tabular-nums {{ $difference !== null && $difference > 0 ? 'font-semibold text-red-700' : 'text-slate-700' }}">
                                            {{ $difference === null ? $empty : format_qty($difference) }}
                                        </td>
                                        <td class="hidden px-4 py-3 text-sm text-slate-600 md:table-cell">
                                            {{ $discrepancy === null ? $empty : enum_label('discrepancy_reason', $discrepancy->reason) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.bast.show.discrepancy_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('distribution.bast.show.discrepancy_description') }}</p>
                    </div>

                    <div class="p-5">
                        @if ($bast->discrepancies->isEmpty())
                            <p class="text-sm text-slate-500">{{ __('distribution.bast.show.discrepancy_empty') }}</p>
                        @else
                            <ul class="space-y-2 text-sm text-slate-700">
                                @foreach ($bast->discrepancies as $discrepancy)
                                    <li class="flex flex-wrap items-center gap-2 rounded-lg border border-red-100 bg-red-50/60 px-3 py-2">
                                        <span class="font-semibold tabular-nums text-red-700">{{ format_qty($discrepancy->qty_short_base) }}</span>
                                        <span>{{ enum_label('discrepancy_reason', $discrepancy->reason) }}</span>
                                        @if ($discrepancy->notes)
                                            <span class="text-xs text-slate-500">{{ $discrepancy->notes }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('distribution.bast.show.signed_file') }}</h2>

                    @if ($bast->signed_file_path === null)
                        <p class="mt-3 text-xs text-slate-500">{{ __('distribution.bast.show.no_file') }}</p>
                    @else
                        <x-button
                            size="sm"
                            variant="secondary"
                            :href="url('/api/v1/bast/'.$bast->getKey().'/signed-file')"
                            class="mt-3 w-full"
                        >
                            <x-slot:icon><x-icon name="document" class="size-4" /></x-slot:icon>
                            {{ __('distribution.bast.show.download') }}
                        </x-button>
                    @endif

                    @if ($bast->notes)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('distribution.bast.show.notes_title') }}</h3>
                            <p class="mt-1 text-sm text-slate-700">{{ $bast->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
