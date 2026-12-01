@props([
    'facility' => null,
    'period' => null,
    'periodType' => 'MONTHLY',
    'status' => null,
    'lines' => [],
    'subUnits' => [],
    'drugNames' => [],
    'unit' => null,
    'showGranted' => false,
    'grantedEditable' => false,
])

@php
    $normalize = function (array $line) use ($drugNames): array {
        $start = (float) ($line['stock_start_base'] ?? $line['start'] ?? 0);
        $received = (float) ($line['received_base'] ?? $line['received'] ?? 0);
        $provision = (float) ($line['provision_base'] ?? ($start + $received));
        $usage = (float) ($line['usage_base'] ?? $line['usage'] ?? 0);
        $stockEnd = (float) ($line['stock_end_base'] ?? max(0, $provision - $usage));
        $stockOptimum = (float) ($line['stock_optimum_base'] ?? $line['stock_optimum'] ?? 0);
        $requested = (float) ($line['requested_base'] ?? max(0, $stockOptimum - $stockEnd));

        $drugId = $line['drug_id'] ?? null;
        $drugValue = $line['drug'] ?? null;

        if (is_array($drugValue)) {
            $drugValue = collect([
                $drugValue['generic_name'] ?? null,
                $drugValue['strength'] ?? null,
                $drugValue['dosage_form'] ?? null,
            ])->filter()->join(' · ');
        }

        $drug = $drugValue ?? $line['drug_name'] ?? ($drugId !== null ? ($drugNames[$drugId] ?? null) : null) ?? ($drugId !== null ? __('components.lplpo.drug_fallback', ['id' => $drugId]) : '—');

        return [
            'id' => $line['id'] ?? null,
            'drug' => $drug,
            'stock_start_base' => $start,
            'received_base' => $received,
            'provision_base' => $provision,
            'usage_base' => $usage,
            'stock_end_base' => $stockEnd,
            'stock_optimum_base' => $stockOptimum,
            'requested_base' => $requested,
            'granted_base' => isset($line['granted_base']) ? (float) $line['granted_base'] : null,
            'note' => $line['note'] ?? null,
            'per_fund' => $line['per_fund'] ?? $line['per_fund_json'] ?? [],
        ];
    };

    $normalizedLines = collect($lines)->map($normalize)->values()->all();

    $normalizedSubUnits = collect($subUnits)->map(function (array $subUnit) use ($normalize): array {
        $name = $subUnit['name']
            ?? $subUnit['facility']['name']
            ?? $subUnit['snapshot_json']['facility']['name']
            ?? __('components.lplpo.subunit_fallback');
        $subLines = $subUnit['lines'] ?? $subUnit['snapshot_json']['lines'] ?? [];

        return [
            'name' => $name,
            'lines' => collect($subLines)->map($normalize)->values()->all(),
        ];
    })->values()->all();

    $sum = function (array $items, string $key): float {
        return collect($items)->sum(fn (array $line): float => (float) ($line[$key] ?? 0));
    };

    $totals = [
        'stock_start_base' => $sum($normalizedLines, 'stock_start_base'),
        'received_base' => $sum($normalizedLines, 'received_base'),
        'provision_base' => $sum($normalizedLines, 'provision_base'),
        'usage_base' => $sum($normalizedLines, 'usage_base'),
        'stock_end_base' => $sum($normalizedLines, 'stock_end_base'),
        'stock_optimum_base' => $sum($normalizedLines, 'stock_optimum_base'),
        'requested_base' => $sum($normalizedLines, 'requested_base'),
        'granted_base' => $sum($normalizedLines, 'granted_base'),
    ];

    $periodLabel = $period;
    if ($period !== null) {
        try {
            $periodLabel = $period instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($period)->translatedFormat('F Y')
                : \Carbon\CarbonImmutable::parse((string) $period)->translatedFormat('F Y');
        } catch (\Throwable) {
            $periodLabel = (string) $period;
        }
    }

    $statusTones = [
        'draft' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'submitted' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'rejected' => 'bg-red-50 text-red-700 ring-red-600/15',
    ];
    $statusTone = $statusTones[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/15';
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 p-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('components.lplpo.eyebrow') }}</p>
            <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $facility ?? __('components.lplpo.title_fallback') }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('components.lplpo.period', ['period' => $periodLabel ?? '—']) }} · {{ enum_label('period_type', $periodType) }}
                @if ($unit !== null) · {{ __('components.lplpo.unit', ['unit' => $unit]) }} @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($status !== null)
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $statusTone }}">
                    {{ enum_label('lplpo_status', $status) }}
                </span>
            @endif
            @if (! $slot->isEmpty())
                {{ $slot }}
            @endif
        </div>
    </div>

    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-[11px] text-slate-500">
        <span class="font-medium text-slate-600">{{ __('components.lplpo.formula_label') }}</span>
        {{ __('components.lplpo.formula') }}
    </div>

    @include('components.partials.lplpo-table', [
        'lines' => $normalizedLines,
        'totals' => $totals,
        'compact' => false,
        'showFund' => false,
        'showGranted' => $showGranted,
        'grantedEditable' => $grantedEditable,
    ])

    @if ($normalizedSubUnits !== [])
        <div class="border-t border-slate-200 p-5">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ __('components.lplpo.subunit_title') }}</p>
                    <p class="text-xs text-slate-500">{{ __('components.lplpo.subunit_description') }}</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ __('components.lplpo.subunit_count', ['count' => count($normalizedSubUnits)]) }}</span>
            </div>

            <div class="space-y-2">
                @foreach ($normalizedSubUnits as $subUnit)
                    <details class="group rounded-lg border border-slate-200" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                            <span class="flex items-center gap-2">
                                <x-icon name="building" class="size-4 text-slate-400" />
                                {{ $subUnit['name'] }}
                            </span>
                            <span class="flex items-center gap-2 text-[11px] text-slate-400">
                                {{ __('components.lplpo.drug_count', ['count' => count($subUnit['lines'])]) }}
                                <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                            </span>
                        </summary>
                        <div class="border-t border-slate-100">
                            @include('components.partials.lplpo-table', [
                                'lines' => $subUnit['lines'],
                                'totals' => null,
                                'compact' => true,
                                'showFund' => true,
                            ])
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    @endif
</div>
