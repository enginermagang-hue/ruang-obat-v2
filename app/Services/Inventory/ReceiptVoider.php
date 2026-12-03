<?php

namespace App\Services\Inventory;

use App\Models\PurchaseOrder;
use App\Models\QuarantineLot;
use App\Models\Receipt;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use App\Services\Procurement\BudgetService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Void penerimaan yang sudah diposting (Database-Schema.md §4.3):
 * - Tidak menghapus dokumen; status menjadi `voided`.
 * - Saldo lot dikembalikan lewat ledger `RECEIPT_VOID` (qty_out).
 * - `purchase_order_items.received_base` dan `budgets.actual` dikembalikan.
 * Semua langkah dalam satu transaksi dengan row lock.
 */
final class ReceiptVoider
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function void(Receipt $receipt, User $actor, string $reason, ?Carbon $at = null): Receipt
    {
        $at ??= now();

        return DB::transaction(function () use ($receipt, $actor, $reason, $at): Receipt {
            /** @var Receipt $locked */
            $locked = Receipt::query()->whereKey($receipt->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === 'voided') {
                abort(422, 'Penerimaan ini sudah dibatalkan.');
            }

            if ($locked->status !== 'posted') {
                abort(422, 'Hanya penerimaan yang sudah diposting yang bisa dibatalkan.');
            }

            foreach ($locked->items()->get() as $item) {
                $state = $item->condition === 'damaged' ? 'QUARANTINE' : 'AVAILABLE';

                /** @var StockLot $lot */
                $lot = StockLot::query()
                    ->where('facility_id', $locked->facility_id)
                    ->where('drug_id', $item->drug_id)
                    ->where('batch_no', $item->batch_no)
                    ->where('expired_date', $item->expired_date)
                    ->where('fund_source_id', $item->fund_source_id)
                    ->where('state', $state)
                    ->lockForUpdate()
                    ->firstOrFail();

                $qty = (float) $item->qty_base;
                $newBalance = (float) $lot->qty_on_hand_base - $qty;

                if ($newBalance < -0.0001) {
                    abort(422, "Saldo batch {$item->batch_no} tidak mencukupi untuk pembatalan penerimaan.");
                }

                StockLedger::query()->create([
                    'facility_id' => $locked->facility_id,
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $item->drug_id,
                    'batch_no' => $item->batch_no,
                    'expired_date' => $item->expired_date,
                    'fund_source_id' => $item->fund_source_id,
                    'doc_type' => 'RECEIPT_VOID',
                    'doc_id' => $locked->getKey(),
                    'doc_number' => $locked->receipt_number,
                    'qty_in_base' => 0,
                    'qty_out_base' => $qty,
                    'balance_after_base' => $newBalance,
                    'reason' => $reason,
                    'created_by' => $actor->getKey(),
                    'created_at' => $at,
                ]);

                StockLot::query()->whereKey($lot->getKey())->update([
                    'qty_on_hand_base' => $newBalance,
                    'last_movement_at' => $at,
                    'updated_at' => $at,
                ]);

                // Buang label karantina untuk item rusak (lot dikembalikan ke nol).
                if ($state === 'QUARANTINE' && $newBalance <= 0.0001) {
                    QuarantineLot::query()->where('stock_lot_id', $lot->getKey())->delete();
                }

                if ($item->po_item_id !== null) {
                    DB::table('purchase_order_items')
                        ->where('id', $item->po_item_id)
                        ->decrement('received_base', $qty);
                }
            }

            $locked->forceFill([
                'status' => 'voided',
                'voided_at' => $at,
                'voided_by' => $actor->getKey(),
                'void_reason' => $reason,
            ])->save();

            $this->decreaseBudgetActual($locked);
            $this->refreshPurchaseOrderStatus($locked);

            return $locked->refresh();
        });
    }

    private function decreaseBudgetActual(Receipt $receipt): void
    {
        $totals = $receipt->items()
            ->selectRaw('fund_source_id, SUM(subtotal) as total')
            ->groupBy('fund_source_id')
            ->pluck('total', 'fund_source_id');

        $year = Carbon::parse($receipt->received_at)->year;

        foreach ($totals as $fundSourceId => $total) {
            $this->budgets->decreaseActual(
                (int) $receipt->facility_id,
                (int) $fundSourceId,
                $year,
                (float) $total,
            );
        }
    }

    private function refreshPurchaseOrderStatus(Receipt $receipt): void
    {
        if ($receipt->purchase_order_id === null) {
            return;
        }

        /** @var PurchaseOrder|null $order */
        $order = PurchaseOrder::query()->whereKey($receipt->purchase_order_id)->lockForUpdate()->first();

        if ($order === null || $order->status === 'cancelled' || $order->status === 'rejected') {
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

            return;
        }

        // Semua penerimaan dibatalkan: kembali ke status approved (jika punya pagu komit).
        $order->forceFill(['status' => 'approved'])->save();
    }
}
