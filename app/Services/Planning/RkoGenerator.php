<?php

namespace App\Services\Planning;

use App\Models\Facility;
use App\Models\Rko;
use App\Models\RkoLine;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * RKO (FR-10): A = (B + C + D) − E
 * - B = stok kerja = rata-rata pemakaian × interval distribusi
 * - C = buffer = B × buffer_pct
 * - D = lead time = rata-rata pemakaian × lead_time_months
 * - E = stok akhir (lot AVAILABLE fasilitas)
 *
 * Sumber data: `usages` 12 bulan terakhir (resep/tindakan/luar gedung; susut tidak dihitung)
 * + saldo `stock_lots`. RKO tetap diajukan ke Dinas untuk semua sumber dana (Permenkes 5/2019).
 */
final class RkoGenerator
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function generate(User $actor, array $data): Rko
    {
        $facility = Facility::query()->findOrFail($data['facility_id']);
        $year = (int) $data['year'];

        if (Rko::query()->where('facility_id', $facility->getKey())->where('year', $year)->exists()) {
            abort(422, 'RKO untuk fasilitas & tahun ini sudah ada.');
        }

        $bufferPct = (float) ($data['buffer_pct'] ?? 20);
        $leadTime = (float) ($data['lead_time_months'] ?? 1);
        $interval = (float) ($data['distribution_interval_months'] ?? 1);

        return DB::transaction(function () use ($facility, $year, $data, $bufferPct, $leadTime, $interval, $actor): Rko {
            $rko = Rko::query()->create([
                'facility_id' => $facility->getKey(),
                'year' => $year,
                'source_channel' => $facility->is_blud ? 'SELF_MANAGED' : 'VIA_IFK',
                'status' => 'draft',
                'created_by' => $actor->getKey(),
            ]);

            $lines = isset($data['lines'])
                ? $this->manualLines((int) $facility->getKey(), $data['lines'])
                : $this->derivedLines((int) $facility->getKey(), $bufferPct, $leadTime, $interval);

            foreach ($lines as $line) {
                RkoLine::query()->create([
                    'rko_id' => $rko->getKey(),
                    'drug_id' => $line['drug_id'],
                    'avg_usage_12m' => $line['avg_usage_12m'],
                    'buffer_pct' => $bufferPct,
                    'lead_time_months' => $leadTime,
                    'stock_end_base' => $line['stock_end_base'],
                    'need_base' => $line['need_base'],
                    'justification' => $line['justification'] ?? null,
                ]);
            }

            return $rko->refresh();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function derivedLines(int $facilityId, float $bufferPct, float $leadTime, float $interval): array
    {
        $start = Carbon::now()->subMonths(12)->startOfMonth();
        $end = Carbon::now()->startOfMonth();

        $usage = DB::table('usages')
            ->selectRaw('drug_id, SUM(qty_base) / 12 as avg_usage')
            ->where('facility_id', $facilityId)
            ->whereNull('voided_at')
            ->whereIn('activity_type', ['prescription', 'procedure', 'outreach'])
            ->whereDate('used_at', '>=', $start->toDateString())
            ->whereDate('used_at', '<', $end->toDateString())
            ->groupBy('drug_id')
            ->pluck('avg_usage', 'drug_id');

        $stock = DB::table('stock_lots')
            ->selectRaw('drug_id, SUM(qty_on_hand_base) as qty')
            ->where('facility_id', $facilityId)
            ->where('state', 'AVAILABLE')
            ->groupBy('drug_id')
            ->pluck('qty', 'drug_id');

        $drugIds = collect($usage->keys())->merge($stock->keys())->unique()->sort()->values();

        $lines = [];

        foreach ($drugIds as $drugId) {
            $avg = (float) ($usage[$drugId] ?? 0);
            $endStock = (float) ($stock[$drugId] ?? 0);

            $b = $avg * $interval;
            $c = $b * ($bufferPct / 100);
            $d = $avg * $leadTime;

            if ($avg <= 0 && $endStock <= 0) {
                continue;
            }

            $lines[] = [
                'drug_id' => (int) $drugId,
                'avg_usage_12m' => round($avg, 4),
                'stock_end_base' => round($endStock, 4),
                'need_base' => round(max(0, $b + $c + $d - $endStock), 4),
                'justification' => null,
            ];
        }

        return $lines;
    }

    /**
     * @param  array<int, array<string, mixed>>  $input
     * @return array<int, array<string, mixed>>
     */
    private function manualLines(int $facilityId, array $input): array
    {
        $lines = [];

        foreach ($input as $line) {
            $drugId = (int) $line['drug_id'];
            $stockEnd = isset($line['stock_end_base'])
                ? (float) $line['stock_end_base']
                : (float) DB::table('stock_lots')
                    ->where('facility_id', $facilityId)
                    ->where('drug_id', $drugId)
                    ->where('state', 'AVAILABLE')
                    ->sum('qty_on_hand_base');

            $lines[] = [
                'drug_id' => $drugId,
                'avg_usage_12m' => (float) ($line['avg_usage_12m'] ?? 0),
                'stock_end_base' => round($stockEnd, 4),
                'need_base' => round((float) ($line['need_base'] ?? 0), 4),
                'justification' => $line['justification'] ?? null,
            ];
        }

        return $lines;
    }
}
