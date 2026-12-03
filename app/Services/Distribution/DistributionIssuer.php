<?php

namespace App\Services\Distribution;

use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\Facility;
use App\Models\StockInTransit;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockRequest;
use App\Models\User;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penerbitan SBBK (FR-17, BR-02/BR-07):
 * - FEFO default; override batch wajib alasan.
 * - Sumber dana VIA_IFK saja.
 * - Tujuan harus fasilitas anak langsung.
 * - Mutasi keluar + in-transit + ledger dalam satu transaksi ber-lock.
 */
final class DistributionIssuer
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function issue(User $actor, array $data, ?Carbon $at = null): Distribution
    {
        $at ??= now();
        $fromFacility = Facility::query()->findOrFail($data['from_facility_id']);
        $toFacility = Facility::query()->findOrFail($data['to_facility_id']);

        if ((int) $toFacility->parent_id !== (int) $fromFacility->getKey()) {
            abort(422, 'Distribusi hanya ke fasilitas anak langsung (Pustu→PKM→IFK).');
        }

        return DB::transaction(function () use ($actor, $data, $fromFacility, $toFacility, $at): Distribution {
            $distribution = Distribution::query()->create([
                'facility_id' => $fromFacility->getKey(),
                'from_facility_id' => $fromFacility->getKey(),
                'to_facility_id' => $toFacility->getKey(),
                'request_id' => $data['request_id'] ?? null,
                'sbbk_number' => DocumentNumberGenerator::next((int) $fromFacility->getKey(), 'SBBK'),
                'fund_source_id' => (int) $data['fund_source_id'],
                'status' => 'in_transit',
                'issued_by' => $actor->getKey(),
                'issued_at' => $at,
                'created_by' => $actor->getKey(),
                'total_value' => 0,
            ]);

            $totalValue = 0.0;

            foreach ($data['items'] as $item) {
                $qty = (float) $item['qty_issued_base'];
                $lot = $this->resolveLot($fromFacility, $item, $qty);

                $newBalance = (float) $lot->qty_on_hand_base - $qty;

                StockLot::query()->whereKey($lot->getKey())->update([
                    'qty_on_hand_base' => $newBalance,
                    'last_movement_at' => $at,
                    'updated_at' => $at,
                ]);

                $unitCost = (float) ($lot->unit_cost ?? 0);
                $totalValue += $qty * $unitCost;

                $distributionItem = DistributionItem::query()->create([
                    'distribution_id' => $distribution->getKey(),
                    'drug_id' => (int) $item['drug_id'],
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $lot->expired_date,
                    'fund_source_id' => (int) $item['fund_source_id'],
                    'qty_issued_base' => $qty,
                    'qty_received_base' => null,
                    'unit_cost' => $unitCost,
                ]);

                StockLedger::query()->create([
                    'facility_id' => $fromFacility->getKey(),
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $distributionItem->drug_id,
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $lot->expired_date,
                    'fund_source_id' => $distributionItem->fund_source_id,
                    'doc_type' => 'DISTRIBUTION_OUT',
                    'doc_id' => $distribution->getKey(),
                    'doc_number' => $distribution->sbbk_number,
                    'qty_in_base' => 0,
                    'qty_out_base' => $qty,
                    'balance_after_base' => $newBalance,
                    'reason' => $item['reason'] ?? null,
                    'created_by' => $actor->getKey(),
                    'created_at' => $at,
                ]);

                StockInTransit::query()->create([
                    'distribution_id' => $distribution->getKey(),
                    'distribution_item_id' => $distributionItem->getKey(),
                    'from_facility_id' => $fromFacility->getKey(),
                    'to_facility_id' => $toFacility->getKey(),
                    'drug_id' => $distributionItem->drug_id,
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $lot->expired_date,
                    'fund_source_id' => $distributionItem->fund_source_id,
                    'qty_base' => $qty,
                    'status' => 'in_transit',
                    'issued_at' => $at,
                    'days_in_transit' => 0,
                ]);
            }

            $distribution->forceFill(['total_value' => $totalValue])->save();

            if ($distribution->request_id !== null) {
                StockRequest::query()->whereKey($distribution->request_id)
                    ->where('status', 'approved')
                    ->update(['status' => 'shipped']);
            }

            return $distribution->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveLot(Facility $fromFacility, array $item, float $qty): StockLot
    {
        $query = StockLot::query()
            ->where('facility_id', $fromFacility->getKey())
            ->where('drug_id', (int) $item['drug_id'])
            ->where('fund_source_id', (int) $item['fund_source_id'])
            ->where('state', 'AVAILABLE');

        $explicit = isset($item['batch_no'], $item['expired_date']);

        if ($explicit) {
            if (empty($item['reason'])) {
                abort(422, 'Override batch wajib menyertakan alasan (BR-02).');
            }

            $query->where('batch_no', $item['batch_no'])->where('expired_date', $item['expired_date']);
        } else {
            $query->where('qty_on_hand_base', '>=', $qty)->orderBy('expired_date')->orderBy('id');
        }

        /** @var StockLot|null $lot */
        $lot = $query->lockForUpdate()->first();

        if ($lot === null) {
            abort(422, 'Stok tersedia tidak mencukupi untuk obat yang diminta.');
        }

        if ((float) $lot->qty_on_hand_base < $qty) {
            abort(422, "Stok batch {$lot->batch_no} tidak mencukupi.");
        }

        return $lot;
    }
}
