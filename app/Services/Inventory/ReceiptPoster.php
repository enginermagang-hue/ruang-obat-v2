<?php

namespace App\Services\Inventory;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\QuarantineLot;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use App\Services\Procurement\BudgetService;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Posting penerimaan: mutasi stok + ledger append-only (FR-12/16/21).
 * Semua langkah dalam satu transaksi dengan row lock per lot.
 */
final class ReceiptPoster
{
    public function __construct(private readonly BudgetService $budgets) {}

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
            $this->guardPurchaseOrderQuantities($locked, $items);

            foreach ($items as $item) {
                $state = $item->condition === 'damaged' ? 'QUARANTINE' : 'AVAILABLE';
                $lot = $this->lockLot($locked, $item, $state, $at);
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

                if ($state === 'QUARANTINE') {
                    $this->quarantineDamaged($locked, $lot, $actor, $at);
                }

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

    /**
     * Menolak penerimaan melebihi sisa PO (FR-12) dan item PO dari dokumen lain.
     * Dijalankan di dalam transaksi dengan row lock agar dua verifikator tidak
     * bisa menerima melebihi qty PO secara bersamaan.
     *
     * @param  Collection<int, ReceiptItem>  $items
     */
    private function guardPurchaseOrderQuantities(Receipt $receipt, Collection $items): void
    {
        if ($receipt->purchase_order_id === null) {
            return;
        }

        /** @var PurchaseOrder|null $order */
        $order = PurchaseOrder::query()->whereKey($receipt->purchase_order_id)->lockForUpdate()->first();

        abort_if($order === null, 422, 'PO referensi penerimaan tidak ditemukan.');

        /** @var array<int, float> $requested */
        $requested = [];

        foreach ($items as $item) {
            if ($item->po_item_id === null) {
                continue;
            }

            $requested[(int) $item->po_item_id] = ($requested[(int) $item->po_item_id] ?? 0) + (float) $item->qty_base;
        }

        if ($requested === []) {
            return;
        }

        $orderItems = PurchaseOrderItem::query()
            ->whereIn('id', array_keys($requested))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($requested as $poItemId => $quantity) {
            /** @var PurchaseOrderItem|null $orderItem */
            $orderItem = $orderItems->get($poItemId);

            if ($orderItem === null || (int) $orderItem->purchase_order_id !== (int) $order->getKey()) {
                abort(422, 'Item PO tidak berasal dari PO yang dirujuk penerimaan ini.');
            }

            $remaining = (float) $orderItem->qty_base - (float) $orderItem->received_base;

            if ($quantity > $remaining + 0.0001) {
                abort(422, 'Jumlah terima melebihi sisa PO. Sisa yang belum diterima: '.format_qty(max(0, $remaining)).'.');
            }
        }
    }

    /**
     * Item rusak langsung masuk karantina sesuai BR-08 (bukan lot AVAILABLE).
     */
    private function quarantineDamaged(Receipt $receipt, StockLot $lot, User $actor, Carbon $at): void
    {
        if (QuarantineLot::query()->where('stock_lot_id', $lot->getKey())->exists()) {
            return;
        }

        $quarantine = QuarantineLot::query()->create([
            'stock_lot_id' => $lot->getKey(),
            'facility_id' => $receipt->facility_id,
            'reason' => 'damaged',
            'quarantined_at' => $at,
            'label_code' => DocumentNumberGenerator::next((int) $receipt->facility_id, 'QRN'),
        ]);

        AuditLogger::write('DESTRUCTION', 'quarantine.created', $quarantine, null, [
            'reason' => 'damaged',
            'receipt_id' => $receipt->getKey(),
            'receipt_number' => $receipt->receipt_number,
        ], $quarantine->label_code, $actor);
    }

    private function lockLot(Receipt $receipt, ReceiptItem $item, string $state, Carbon $at): StockLot
    {
        $lot = StockLot::query()
            ->where('facility_id', $receipt->facility_id)
            ->where('drug_id', $item->drug_id)
            ->where('batch_no', $item->batch_no)
            ->where('expired_date', $item->expired_date)
            ->where('fund_source_id', $item->fund_source_id)
            ->where('state', $state)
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
            'state' => $state,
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

        // Tahun pagu mengikuti tanggal penerimaan, bukan tanggal posting.
        $year = Carbon::parse($receipt->received_at)->year;

        foreach ($totals as $fundSourceId => $total) {
            $this->budgets->increaseActual(
                (int) $receipt->facility_id,
                (int) $fundSourceId,
                $year,
                (float) $total,
            );
        }
    }
}
