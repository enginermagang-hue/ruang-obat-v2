<?php

namespace App\Services\Procurement;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya penulis kolom `budgets.committed` dan `budgets.actual`
 * (Database-Schema.md §3.6). Semua pemanggilan terjadi di dalam transaksi
 * dokumen sumber sehingga pagu selalu konsisten dengan ledger.
 *
 * - `committed` naik saat PO approved, turun saat PO cancelled/rejected.
 * - `actual` naik saat penerimaan posted, turun saat penerimaan voided.
 */
final class BudgetService
{
    public function commit(int $facilityId, int $fundSourceId, int $year, float $amount): void
    {
        $this->adjust($facilityId, $fundSourceId, $year, committedDelta: $amount);
    }

    public function releaseCommitment(int $facilityId, int $fundSourceId, int $year, float $amount): void
    {
        $this->adjust($facilityId, $fundSourceId, $year, committedDelta: -$amount);
    }

    public function increaseActual(int $facilityId, int $fundSourceId, int $year, float $amount): void
    {
        $this->adjust($facilityId, $fundSourceId, $year, actualDelta: $amount);
    }

    public function decreaseActual(int $facilityId, int $fundSourceId, int $year, float $amount): void
    {
        $this->adjust($facilityId, $fundSourceId, $year, actualDelta: -$amount);
    }

    /**
     * Sisa pagu `committed` yang tersedia untuk komitmen baru.
     */
    public function availableCommitment(int $facilityId, int $fundSourceId, int $year): ?float
    {
        $budget = DB::table('budgets')
            ->where('year', $year)
            ->where('facility_id', $facilityId)
            ->where('fund_source_id', $fundSourceId)
            ->first();

        if ($budget === null) {
            return null;
        }

        return (float) $budget->pagu - (float) $budget->committed;
    }

    private function adjust(int $facilityId, int $fundSourceId, int $year, float $committedDelta = 0.0, float $actualDelta = 0.0): void
    {
        if (abs($committedDelta) < 0.0001 && abs($actualDelta) < 0.0001) {
            return;
        }

        $query = DB::table('budgets')
            ->where('year', $year)
            ->where('facility_id', $facilityId)
            ->where('fund_source_id', $fundSourceId);

        if (abs($committedDelta) >= 0.0001) {
            $query->increment('committed', $committedDelta, ['updated_at' => Carbon::now()]);
        }

        if (abs($actualDelta) >= 0.0001) {
            DB::table('budgets')
                ->where('year', $year)
                ->where('facility_id', $facilityId)
                ->where('fund_source_id', $fundSourceId)
                ->increment('actual', $actualDelta, ['updated_at' => Carbon::now()]);
        }
    }
}
