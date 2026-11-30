<?php

namespace App\Services\Inventory;

use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\Usage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pemakaian mengurangi lot AVAILABLE + ledger USAGE (FR-19/FR-21).
 * Koreksi tidak lewat edit/hapus; gunakan void dokumen atau opname.
 */
final class UsageRecorder
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function record(User $actor, array $data, ?Carbon $at = null): Usage
    {
        $at ??= now();

        return DB::transaction(function () use ($actor, $data, $at): Usage {
            /** @var StockLot $lot */
            $lot = StockLot::query()->whereKey($data['stock_lot_id'])->lockForUpdate()->firstOrFail();

            if ((int) $lot->facility_id !== (int) $data['facility_id']) {
                abort(422, 'Lot stok bukan milik fasilitas ini.');
            }

            if ((int) $lot->drug_id !== (int) $data['drug_id']) {
                abort(422, 'Lot stok tidak sesuai dengan obat yang dipakai.');
            }

            if ((int) $lot->fund_source_id !== (int) $data['fund_source_id']) {
                abort(422, 'Sumber dana lot tidak sesuai.');
            }

            $qty = (float) $data['qty_base'];
            $balance = (float) $lot->qty_on_hand_base;

            if ($qty > $balance) {
                abort(422, 'Jumlah pemakaian melebihi saldo lot.');
            }

            $usage = Usage::query()->create([
                'facility_id' => (int) $data['facility_id'],
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => (int) $data['drug_id'],
                'qty_base' => $qty,
                'unit_label' => $data['unit_label'] ?? null,
                'activity_type' => $data['activity_type'],
                'fund_source_id' => (int) $data['fund_source_id'],
                'used_at' => $data['used_at'],
                'created_by' => $actor->getKey(),
            ]);

            $newBalance = $balance - $qty;

            StockLot::query()->whereKey($lot->getKey())->update([
                'qty_on_hand_base' => $newBalance,
                'last_movement_at' => $at,
                'updated_at' => $at,
            ]);

            StockLedger::query()->create([
                'facility_id' => $usage->facility_id,
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => $usage->drug_id,
                'batch_no' => $lot->batch_no,
                'expired_date' => $lot->expired_date,
                'fund_source_id' => $usage->fund_source_id,
                'doc_type' => 'USAGE',
                'doc_id' => $usage->getKey(),
                'doc_number' => 'USG-'.str_pad((string) $usage->getKey(), 6, '0', STR_PAD_LEFT),
                'qty_in_base' => 0,
                'qty_out_base' => $qty,
                'balance_after_base' => $newBalance,
                'reason' => $usage->activity_type,
                'created_by' => $actor->getKey(),
                'created_at' => $at,
            ]);

            return $usage->refresh();
        });
    }
}
