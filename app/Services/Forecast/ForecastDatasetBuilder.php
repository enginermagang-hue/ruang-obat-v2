<?php

namespace App\Services\Forecast;

use App\Models\ForecastDataset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Snapshot data latih (wajib untuk audit/reproduksi, FR-08).
 * `series_json` = 12 nilai base unit terakhir; `data_hash` = SHA-256 seluruh riwayat 24 bulan.
 * ANN ditolak bila histori < 12 bulan berisi.
 */
final class ForecastDatasetBuilder
{
    public const MIN_MONTHS = 12;

    public const HISTORY_MONTHS = 24;

    /**
     * @return array{dataset: ForecastDataset, series: array<int, float>, history: array<int, float>, months: array<int, string>, min: float, max: float}
     */
    public function build(int $facilityId, int $drugId, ?Carbon $asOf = null): array
    {
        $data = $this->historyFor($facilityId, $drugId, $asOf);

        $dataset = ForecastDataset::query()->create([
            'facility_id' => $facilityId,
            'drug_id' => $drugId,
            'window_start' => Carbon::parse($data['months'][array_key_last($data['months'])])->subMonths(11)->toDateString(),
            'window_end' => Carbon::parse($data['months'][array_key_last($data['months'])])->toDateString(),
            'series_json' => $data['series'],
            'min_value' => $data['min'],
            'max_value' => $data['max'],
            'source' => 'LEDGER',
            'data_hash' => hash('sha256', json_encode($data['history'], JSON_THROW_ON_ERROR)),
        ]);

        return [
            'dataset' => $dataset,
            'series' => $data['series'],
            'history' => $data['history'],
            'months' => $data['months'],
            'min' => $data['min'],
            'max' => $data['max'],
        ];
    }

    /**
     * Histori bulanan tanpa menyimpan snapshot (dipakai trainer setelah dataset ada).
     *
     * @return array{series: array<int, float>, history: array<int, float>, months: array<int, string>, min: float, max: float}
     */
    public function historyFor(int $facilityId, int $drugId, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Carbon::now()->startOfMonth()->subMonth())->copy()->startOfMonth();
        $start = $asOf->copy()->subMonths(self::HISTORY_MONTHS - 1);

        $usageRows = DB::table('usages')
            ->select('used_at', 'qty_base')
            ->where('facility_id', $facilityId)
            ->where('drug_id', $drugId)
            ->whereNull('voided_at')
            ->whereIn('activity_type', ['prescription', 'procedure', 'outreach'])
            ->whereDate('used_at', '>=', $start->toDateString())
            ->whereDate('used_at', '<=', $asOf->copy()->endOfMonth()->toDateString())
            ->get();

        $totals = [];

        foreach ($usageRows as $row) {
            $key = Carbon::parse($row->used_at)->format('Y-m');
            $totals[$key] = ($totals[$key] ?? 0.0) + (float) $row->qty_base;
        }

        $months = [];
        $history = [];

        for ($i = 0; $i < self::HISTORY_MONTHS; $i++) {
            $month = $start->copy()->addMonths($i);
            $months[] = $month->toDateString();
            $history[] = (float) ($totals[$month->format('Y-m')] ?? 0);
        }

        $nonEmpty = count(array_filter($history, static fn (float $value): bool => $value > 0));

        if ($nonEmpty < self::MIN_MONTHS) {
            abort(422, sprintf(
                'Histori <12 bulan (%d bulan berisi). ANN dilarang; gunakan rata-rata 3 bulan / morbiditas.',
                $nonEmpty
            ));
        }

        $series = array_slice($history, -12);
        $min = min($series);
        $max = max($series);

        if ($max <= $min) {
            $max = $min + 1;
        }

        return [
            'series' => $series,
            'history' => $history,
            'months' => $months,
            'min' => $min,
            'max' => $max,
        ];
    }
}
