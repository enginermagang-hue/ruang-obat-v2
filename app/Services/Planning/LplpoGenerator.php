<?php

namespace App\Services\Planning;

use App\Models\Facility;
use App\Models\LplpoLine;
use App\Models\LplpoReport;
use App\Models\LplpoSubUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generator LPLPO (FR-18/FR-19):
 * Persediaan = Stok Awal + Penerimaan; Sisa = Persediaan − Pemakaian.
 * SO = SK + SWK + SWT + SP; Permintaan = max(0, SO − Sisa).
 *
 * Stok awal & mutasi dihitung dari stock_ledger (append-only), sehingga In-Transit
 * yang belum di-BAST otomatis tidak ikut (belum ada DISTRIBUTION_IN di tujuan).
 * LPLPO Puskesmas = gudang PKM + Σ sub-unit (Pustu) pada periode yang sama.
 */
final class LplpoGenerator
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function generate(User $actor, array $data): LplpoReport
    {
        $facility = Facility::query()->findOrFail($data['facility_id']);
        $period = Carbon::parse($data['period_month'].'-01')->startOfMonth();
        $type = $data['period_type'] ?? 'MONTHLY';
        $end = $type === 'QUARTERLY'
            ? $period->copy()->addMonths(3)
            : $period->copy()->addMonth();

        $exists = LplpoReport::query()
            ->where('facility_id', $facility->getKey())
            ->whereDate('period_month', $period->toDateString())
            ->where('period_type', $type)
            ->exists();

        if ($exists) {
            abort(422, 'LPLPO untuk periode ini sudah dibuat.');
        }

        $factors = [
            'buffer_pct' => (float) ($data['buffer_pct'] ?? 20),
            'lead_time_months' => (float) ($data['lead_time_months'] ?? 1),
            'distribution_interval_months' => (float) ($data['distribution_interval_months'] ?? 1),
        ];

        return DB::transaction(function () use ($actor, $facility, $period, $end, $type, $factors): LplpoReport {
            $report = LplpoReport::query()->create([
                'facility_id' => $facility->getKey(),
                'period_month' => $period->toDateString(),
                'period_type' => $type,
                'status' => 'draft',
                'generated_by' => $actor->getKey(),
            ]);

            $own = $this->compute($facility->getKey(), $period, $end);

            $subUnits = Facility::query()->where('parent_id', $facility->getKey())->get();

            foreach ($subUnits as $subUnit) {
                $child = $this->compute($subUnit->getKey(), $period, $end);

                LplpoSubUnit::query()->create([
                    'lplpo_report_id' => $report->getKey(),
                    'sub_unit_facility_id' => $subUnit->getKey(),
                    'snapshot_json' => [
                        'facility' => ['id' => $subUnit->getKey(), 'code' => $subUnit->code, 'name' => $subUnit->name],
                        'period' => $period->toDateString(),
                        'lines' => array_values($child),
                    ],
                ]);

                $own = $this->merge($own, $child);
            }

            foreach ($own as $line) {
                $usage = (float) $line['usage'];
                $start = (float) $line['start'];
                $received = (float) $line['received'];
                $out = (float) $line['out'];

                $provision = $start + $received;
                $stockEnd = max(0, $provision - $out);
                $sk = $usage;
                $swk = $usage * max(0, $factors['distribution_interval_months'] - 1);
                $swt = $usage * $factors['lead_time_months'];
                $sp = $sk * ($factors['buffer_pct'] / 100);
                $so = $sk + $swk + $swt + $sp;

                LplpoLine::query()->create([
                    'lplpo_report_id' => $report->getKey(),
                    'drug_id' => (int) $line['drug_id'],
                    'stock_start_base' => $start,
                    'received_base' => $received,
                    'provision_base' => $provision,
                    'usage_base' => $usage,
                    'stock_end_base' => $stockEnd,
                    'stock_optimum_base' => round($so, 4),
                    'requested_base' => round(max(0, $so - $stockEnd), 4),
                    'per_fund_json' => $line['per_fund'],
                    'note' => null,
                ]);
            }

            return $report->refresh();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function compute(int $facilityId, Carbon $start, Carbon $end): array
    {
        $ledger = DB::table('stock_ledger')
            ->selectRaw(
                'drug_id, fund_source_id,
                 SUM(CASE WHEN created_at < ? THEN qty_in_base - qty_out_base ELSE 0 END) as start_bal,
                 SUM(CASE WHEN created_at >= ? AND created_at < ? THEN qty_in_base ELSE 0 END) as received,
                 SUM(CASE WHEN created_at >= ? AND created_at < ? THEN qty_out_base ELSE 0 END) as out_qty',
                [$start, $start, $end, $start, $end]
            )
            ->where('facility_id', $facilityId)
            ->groupBy('drug_id', 'fund_source_id')
            ->get();

        $usage = DB::table('usages')
            ->selectRaw('drug_id, SUM(qty_base) as total')
            ->where('facility_id', $facilityId)
            ->whereNull('voided_at')
            ->whereDate('used_at', '>=', $start->toDateString())
            ->whereDate('used_at', '<', $end->toDateString())
            ->groupBy('drug_id')
            ->pluck('total', 'drug_id');

        $sources = DB::table('fund_sources')->pluck('code', 'id');

        /** @var array<int, array<string, mixed>> $lines */
        $lines = [];

        foreach ($ledger as $row) {
            $drugId = (int) $row->drug_id;

            if (! isset($lines[$drugId])) {
                $lines[$drugId] = [
                    'drug_id' => $drugId,
                    'start' => 0.0,
                    'received' => 0.0,
                    'out' => 0.0,
                    'usage' => 0.0,
                    'per_fund' => [],
                ];
            }

            $lines[$drugId]['start'] += (float) $row->start_bal;
            $lines[$drugId]['received'] += (float) $row->received;
            $lines[$drugId]['out'] += (float) $row->out_qty;

            $sourceCode = $sources[$row->fund_source_id] ?? ('#'.$row->fund_source_id);
            $lines[$drugId]['per_fund'][$sourceCode] = [
                'start' => (float) $row->start_bal,
                'received' => (float) $row->received,
                'out' => (float) $row->out_qty,
            ];
        }

        foreach ($usage as $drugId => $total) {
            $drugId = (int) $drugId;

            if (! isset($lines[$drugId])) {
                $lines[$drugId] = [
                    'drug_id' => $drugId,
                    'start' => 0.0,
                    'received' => 0.0,
                    'out' => 0.0,
                    'usage' => 0.0,
                    'per_fund' => [],
                ];
            }

            $lines[$drugId]['usage'] += (float) $total;
        }

        return $lines;
    }

    /**
     * @param  array<int, array<string, mixed>>  $own
     * @param  array<int, array<string, mixed>>  $child
     * @return array<int, array<string, mixed>>
     */
    private function merge(array $own, array $child): array
    {
        foreach ($child as $drugId => $line) {
            if (! isset($own[$drugId])) {
                $own[$drugId] = $line;

                continue;
            }

            $own[$drugId]['start'] += $line['start'];
            $own[$drugId]['received'] += $line['received'];
            $own[$drugId]['out'] += $line['out'];
            $own[$drugId]['usage'] += $line['usage'];

            foreach ($line['per_fund'] as $source => $values) {
                $existing = $own[$drugId]['per_fund'][$source] ?? ['start' => 0.0, 'received' => 0.0, 'out' => 0.0];

                $own[$drugId]['per_fund'][$source] = [
                    'start' => $existing['start'] + $values['start'],
                    'received' => $existing['received'] + $values['received'],
                    'out' => $existing['out'] + $values['out'],
                ];
            }
        }

        return $own;
    }
}
