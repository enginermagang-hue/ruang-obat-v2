@props([
    'model' => [],
    'runs' => [],
    'minHistory' => 12,
    'showRuns' => true,
])

@php
    $drug = data_get($model, 'drug.name') ?? data_get($model, 'drug_name') ?? __('components.forecast.drug_fallback');
    $facility = data_get($model, 'facility.name') ?? data_get($model, 'facility_name') ?? null;
    $architecture = data_get($model, 'architecture') ?? '12-x-1';
    $activation = data_get($model, 'activation') ?? 'sigmoid';
    $status = data_get($model, 'status') ?? 'training';
    $mape = data_get($model, 'mape');
    $smape = data_get($model, 'smape');
    $rmse = data_get($model, 'rmse');
    $mse = data_get($model, 'mse');
    $modelVersion = data_get($model, 'model_version');
    $maxEpochs = data_get($model, 'max_epochs');
    $trainedAt = data_get($model, 'trained_at');
    $windowStart = data_get($model, 'dataset.window_start') ?? data_get($model, 'window_start');
    $windowEnd = data_get($model, 'dataset.window_end') ?? data_get($model, 'window_end');
    $dataHash = data_get($model, 'dataset.data_hash') ?? data_get($model, 'data_hash');

    $series = data_get($model, 'series') ?? data_get($model, 'dataset.series_json') ?? [];
    $series = collect($series)
        ->map(fn ($value): float => (float) (is_array($value) ? ($value['qty'] ?? $value['value'] ?? 0) : $value))
        ->values()
        ->all();

    $hasEnoughHistory = count($series) >= (int) $minHistory;

    $prediction = data_get($model, 'prediction');
    $predictionPeriod = data_get($model, 'prediction_period');
    if ($prediction === null && $runs !== []) {
        $latestRun = collect($runs)->firstWhere('run_type', 'LIVE') ?? collect($runs)->last();
        $prediction = data_get($latestRun, 'predicted_base');
        $predictionPeriod = data_get($latestRun, 'period_month');
    }

    $mapeTone = 'slate';
    $mapeValue = $mape !== null ? (float) $mape : null;
    if ($mapeValue !== null) {
        $mapeTone = $mapeValue <= 10 ? 'emerald' : ($mapeValue <= 20 ? 'amber' : 'red');
    }

    $tones = [
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/15',
        'red' => 'bg-red-50 text-red-700 ring-red-600/15',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
    ];

    $statusTone = match ($status) {
        'ready' => 'emerald',
        'training' => 'amber',
        'failed' => 'red',
        default => 'slate',
    };

    $formatDate = function ($value): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return $value instanceof \DateTimeInterface
                ? \Carbon\CarbonImmutable::instance($value)->translatedFormat('j M Y')
                : \Carbon\CarbonImmutable::parse((string) $value)->translatedFormat('j M Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    };

    $sparkline = '';
    if (count($series) > 1) {
        $min = min($series);
        $max = max($series);
        $span = $max - $min;

        foreach ($series as $index => $value) {
            $x = count($series) === 1 ? 0 : ($index / (count($series) - 1)) * 240;
            $y = 44 - ($span > 0 ? (($value - $min) / $span) * 36 : 18);
            $sparkline .= ($index === 0 ? 'M' : ' L').' '.round($x, 2).' '.round($y, 2);
        }
    }

    $recentRuns = collect($runs)
        ->sortByDesc(fn ($run) => (string) (data_get($run, 'period_month') ?? ''))
        ->take(3)
        ->values()
        ->all();

    $mapeTextTone = [
        'emerald' => 'text-emerald-700',
        'amber' => 'text-amber-700',
        'red' => 'text-red-600',
        'slate' => 'text-slate-800',
    ][$mapeTone];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 p-5">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <x-icon name="beaker" class="size-5" />
            </span>
            <div>
                <p class="text-sm font-semibold text-slate-900">{{ $drug }}</p>
                <p class="text-xs text-slate-500">
                    {{ $facility ?? __('components.forecast.facility_fallback') }} · ANN {{ $architecture }} · {{ $activation }}
                    @if ($modelVersion !== null) · v{{ $modelVersion }} @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $tones[$statusTone] }}">
                {{ enum_label('forecast_status', $status) }}
            </span>
            @if (! $slot->isEmpty())
                {{ $slot }}
            @endif
        </div>
    </div>

    <div class="grid gap-4 p-5 sm:grid-cols-[1fr_auto]">
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">MAPE</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums {{ $mapeTextTone }}">{{ $mapeValue !== null ? number_format($mapeValue, 2, ',', '.').'%' : '—' }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">SMAPE</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-slate-800">{{ $smape !== null ? number_format((float) $smape, 2, ',', '.').'%' : '—' }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">RMSE</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-slate-800">{{ $rmse !== null ? format_qty($rmse) : '—' }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 px-3 py-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">MSE</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums text-slate-800">{{ $mse !== null ? number_format((float) $mse, 4, ',', '.') : '—' }}</p>
                </div>
            </div>

            @if ($sparkline !== '')
                <div class="rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">{{ __('components.forecast.history') }}</p>
                        <p class="text-[10px] text-slate-400">{{ __('components.forecast.months', ['count' => count($series)]) }}</p>
                    </div>
                    <svg viewBox="0 0 240 48" preserveAspectRatio="none" class="mt-1 h-12 w-full text-emerald-600" role="img" aria-label="{{ __('components.forecast.history_aria') }}">
                        <path d="{{ $sparkline }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="mt-1 flex items-center justify-between text-[10px] text-slate-400">
                        <span>{{ $formatDate($windowStart) ?? '—' }}</span>
                        <span>{{ $formatDate($windowEnd) ?? '—' }}</span>
                    </div>
                </div>
            @endif

            @if ($showRuns && $recentRuns !== [])
                <div class="overflow-hidden rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50/80 text-[10px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-2 text-left">{{ __('components.forecast.runs.period') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('components.forecast.runs.prediction') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('components.forecast.runs.actual') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('components.forecast.runs.error') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentRuns as $run)
                                <tr>
                                    <td class="px-3 py-2 text-slate-600">{{ $formatDate(data_get($run, 'period_month')) ?? '—' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-slate-700">{{ format_qty(data_get($run, 'predicted_base')) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-slate-700">{{ data_get($run, 'actual_base') !== null ? format_qty(data_get($run, 'actual_base')) : '—' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums {{ (float) (data_get($run, 'error_pct') ?? 0) > 10 ? 'text-red-600' : 'text-emerald-700' }}">
                                        {{ data_get($run, 'error_pct') !== null ? number_format((float) data_get($run, 'error_pct'), 2, ',', '.').'%' : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="min-w-48 rounded-lg border border-emerald-200 bg-emerald-50/60 p-4 text-center">
            <p class="text-[10px] font-medium uppercase tracking-wider text-emerald-700">{{ __('components.forecast.prediction_title') }}</p>
            @if ($hasEnoughHistory && $prediction !== null)
                <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-800">{{ format_qty($prediction) }}</p>
                <p class="text-[11px] text-emerald-700/80">{{ $formatDate($predictionPeriod) ?? __('components.forecast.prediction_period_fallback') }}</p>
                <p class="mt-2 text-[10px] leading-relaxed text-emerald-700/70">{{ __('components.forecast.prediction_formula_prefix') }} <strong>B</strong> {{ __('components.forecast.prediction_formula_suffix') }}</p>
            @else
                <p class="mt-2 text-sm font-medium text-slate-600">{{ __('components.forecast.history_insufficient') }}</p>
                <p class="mt-1 text-[11px] text-slate-500">{{ __('components.forecast.history_minimum', ['count' => $minHistory]) }}</p>
            @endif

            @if ($dataHash !== null)
                <p class="mt-3 truncate font-mono text-[9px] text-emerald-700/60" title="{{ $dataHash }}">hash {{ substr((string) $dataHash, 0, 12) }}…</p>
            @endif
        </div>
    </div>

    @if (! $hasEnoughHistory || $status === 'failed' || $status === 'training')
        <div class="border-t border-slate-200 p-4">
            <x-feedback
                :type="$status === 'failed' ? 'error' : 'warning'"
                :title="$status === 'failed' ? __('components.forecast.failed_title') : ($status === 'training' ? __('components.forecast.training_title') : __('components.forecast.history_title'))"
                :message="$status === 'failed' ? (data_get($model, 'failure_reason') ?? __('components.forecast.failed_message')) : ($status === 'training' ? __('components.forecast.training_message') : __('components.forecast.history_message'))"
            />
        </div>
    @endif
</div>
