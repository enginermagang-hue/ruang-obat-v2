<?php

namespace App\Services\Inventory;

use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Posting penerimaan: mutasi stok + ledger append-only (FR-12/16/21).
 * Semua langkah dalam satu transaksi dengan row lock per lot.
 */
final class ReceiptPoster
{
    public function post(Receipt $receipt, User $actor, ?Carbon $at = null): Receipt
    {
        $at ??= now();

        return DB::transaction(function () use ($receipt, $actor, $at): Receipt {
            /** @var Receipt $locked */
            $locked = Receipt::query()->whereKey($receipt->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'draft') {
                abort(422, 'Penerimaan sudah diposting.');
            }

            $items = $locked->items()->get();
            $this->guardExpiredItems($items);

            foreach ($items as $item) {
                $lot = $this->lockLot($locked, $item, $at);
                $newBalance = (float) $lot->qty_on_hand_base + (float) $item->qty_base;

                StockLot::query()->whereKey($lot->getKey())->update([
                    'qty_on_hand_base' => $newBalance,
                    'unit_cost' => $item->unit_price,
                    'last_movement_at' => $at,
                    'updated_at' => $at,
                ]);

                StockLedger::query()->create([
                    'facility_id' => $locked->facility_id,
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $item->drug_id,
                    'batch_no' => $item->batch_no,
                    'expired_date' => $item->expired_date,
                    'fund_source_id' => $item->fund_source_id,
                    'doc_type' => 'RECEIPT',
                    'doc_id' => $locked->getKey(),
                    'doc_number' => $locked->receipt_number,
                    'qty_in_base' => $item->qty_base,
                    'qty_out_base' => 0,
                    'balance_after_base' => $newBalance,
                    'reason' => null,
                    'created_by' => $actor->getKey(),
                    'created_at' => $at,
                ]);

                if ($item->po_item_id !== null) {
                    DB::table('purchase_order_items')
                        ->where('id', $item->po_item_id)
                        ->increment('received_base', (float) $item->qty_base);
                }
            }

            $locked->forceFill([
                'status' => 'posted',
                'verified_by' => $actor->getKey(),
                'verified_at' => $at,
            ])->save();

            $this->refreshPurchaseOrderStatus($locked);
            $this->increaseBudgetActual($locked);

            return $locked->refresh();
        });
    }

    /**
     * @param  Collection<int, ReceiptItem>  $items
     */
    private function guardExpiredItems(Collection $items): void
    {
        foreach ($items as $item) {
            $expired = Carbon::parse($item->expired_date);

            if ($expired->isBefore(now()->startOfDay())) {
                abort(422, "Batch {$item->batch_no} sudah kedaluwarsa dan tidak boleh diposting.");
            }
        }
    }

    private function lockLot(Receipt $receipt, ReceiptItem $item, Carbon $at): StockLot
    {
        $lot = StockLot::query()
            ->where('facility_id', $receipt->facility_id)
            ->where('drug_id', $item->drug_id)
            ->where('batch_no', $item->batch_no)
            ->where('expired_date', $item->expired_date)
            ->where('fund_source_id', $item->fund_source_id)
            ->where('state', 'AVAILABLE')
            ->lockForUpdate()
            ->first();

        if ($lot !== null) {
            return $lot;
        }

        $lot = StockLot::query()->create([
            'facility_id' => $receipt->facility_id,
            'drug_id' => $item->drug_id,
            'batch_no' => $item->batch_no,
            'expired_date' => $item->expired_date,
            'fund_source_id' => $item->fund_source_id,
            'state' => 'AVAILABLE',
            'qty_on_hand_base' => 0,
            'unit_cost' => $item->unit_price,
            'last_movement_at' => $at,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        return StockLot::query()->whereKey($lot->getKey())->lockForUpdate()->firstOrFail();
    }

    private function refreshPurchaseOrderStatus(Receipt $receipt): void
    {
        if ($receipt->purchase_order_id === null) {
            return;
        }

        /** @var PurchaseOrder|null $order */
        $order = PurchaseOrder::query()->whereKey($receipt->purchase_order_id)->lockForUpdate()->first();

        if ($order === null) {
            return;
        }

        $items = $order->items()->get();
        $fullyReceived = $items->isNotEmpty() && $items->every(
            fn ($item): bool => (float) $item->received_base >= (float) $item->qty_base
        );

        if ($fullyReceived) {
            $order->forceFill(['status' => 'closed'])->save();

            return;
        }

        if ($items->contains(fn ($item): bool => (float) $item->received_base > 0)) {
            $order->forceFill(['status' => 'partial'])->save();
        }
    }

    private function increaseBudgetActual(Receipt $receipt): void
    {
        $totals = $receipt->items()
            ->selectRaw('fund_source_id, SUM(subtotal) as total')
            ->groupBy('fund_source_id')
            ->pluck('total', 'fund_source_id');

        foreach ($totals as $fundSourceId => $total) {
            DB::table('budgets')
                ->where('year', (int) now()->year)
                ->where('facility_id', $receipt->facility_id)
                ->where('fund_source_id', (int) $fundSourceId)
                ->increment('actual', (float) $total);
        }
    }
}
