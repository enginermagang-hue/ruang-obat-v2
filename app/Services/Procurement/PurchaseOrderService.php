<?php

namespace App\Services\Procurement;

use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aturan pengadaan (PRD BR-04/BR-05):
 * - VIA_IFK hanya PO di IFK Dinas; SELF_MANAGED hanya fasilitas BLUD.
 * - SoD pembuat ≠ penyetuju (ditegakkan Policy).
 * - Komitmen pagu dicatat saat approve, dilepas saat cancel.
 */
final class PurchaseOrderService
{
    public function __construct(private readonly BudgetService $budgets) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): PurchaseOrder
    {
        $facility = Facility::query()->findOrFail($data['facility_id']);
        $fundSource = FundSource::query()->findOrFail($data['fund_source_id']);

        $this->assertChannelAllowed($facility, $fundSource);

        return DB::transaction(function () use ($actor, $data, $facility, $fundSource): PurchaseOrder {
            $lines = $this->buildLines($data['items']);

            $order = PurchaseOrder::query()->create([
                'facility_id' => $facility->getKey(),
                'fund_source_id' => $fundSource->getKey(),
                'supplier_id' => $data['supplier_id'],
                'rko_id' => $data['rko_id'] ?? null,
                'po_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'PO'),
                'external_sp_no' => $data['external_sp_no'] ?? null,
                'dpa_ref' => $data['dpa_ref'] ?? null,
                'source_channel' => $fundSource->tipe_penyaluran,
                'status' => 'draft',
                'total_amount' => (float) array_sum(array_column($lines, 'subtotal')),
                'created_by' => $actor->getKey(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->persistLines($order, $lines);

            return $order->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $order, array $data): PurchaseOrder
    {
        $facility = Facility::query()->findOrFail($data['facility_id']);
        $fundSource = FundSource::query()->findOrFail($data['fund_source_id']);

        $this->assertChannelAllowed($facility, $fundSource);

        return DB::transaction(function () use ($order, $data, $facility, $fundSource): PurchaseOrder {
            $lines = $this->buildLines($data['items']);

            $order->items()->delete();

            $order->forceFill([
                'facility_id' => $facility->getKey(),
                'fund_source_id' => $fundSource->getKey(),
                'supplier_id' => $data['supplier_id'],
                'rko_id' => $data['rko_id'] ?? null,
                'external_sp_no' => $data['external_sp_no'] ?? null,
                'dpa_ref' => $data['dpa_ref'] ?? null,
                'source_channel' => $fundSource->tipe_penyaluran,
                'total_amount' => (float) array_sum(array_column($lines, 'subtotal')),
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->persistLines($order, $lines);

            return $order->refresh();
        });
    }

    public function submit(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status !== 'draft') {
            abort(422, 'Hanya PO berstatus draft yang bisa diajukan.');
        }

        $order->forceFill(['status' => 'submitted'])->save();

        return $order->refresh();
    }

    public function approve(PurchaseOrder $order, User $actor, ?Carbon $at = null): PurchaseOrder
    {
        $at ??= now();

        return DB::transaction(function () use ($order, $actor, $at): PurchaseOrder {
            /** @var PurchaseOrder $locked */
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['draft', 'submitted'], true)) {
                abort(422, 'Status PO tidak bisa disetujui.');
            }

            $budget = DB::table('budgets')
                ->where('year', (int) now()->year)
                ->where('facility_id', $locked->facility_id)
                ->where('fund_source_id', $locked->fund_source_id)
                ->lockForUpdate()
                ->first();

            if ($budget === null) {
                abort(422, 'Pagu untuk sumber dana & fasilitas ini belum tersedia.');
            }

            $committed = (float) $budget->committed;
            $pagu = (float) $budget->pagu;
            $total = (float) $locked->total_amount;

            if ($committed + $total > $pagu) {
                abort(422, 'Pagu tidak mencukupi: sisa '.number_format($pagu - $committed, 2, ',', '.').'.');
            }

            $this->budgets->commit(
                (int) $locked->facility_id,
                (int) $locked->fund_source_id,
                (int) now()->year,
                $total,
            );

            $locked->forceFill([
                'status' => 'approved',
                'approved_by' => $actor->getKey(),
                'approved_at' => $at,
            ])->save();

            return $locked->refresh();
        });
    }

    public function cancel(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            /** @var PurchaseOrder $locked */
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['draft', 'submitted', 'approved'], true)) {
                abort(422, 'PO yang sudah menerima barang tidak bisa dibatalkan.');
            }

            if ($locked->status === 'approved') {
                $this->budgets->releaseCommitment(
                    (int) $locked->facility_id,
                    (int) $locked->fund_source_id,
                    (int) now()->year,
                    (float) $locked->total_amount,
                );
            }

            $locked->forceFill(['status' => 'cancelled'])->save();

            return $locked->refresh();
        });
    }

    /**
     * Tolak PO (status `rejected`). Bila PO belum approved, tidak ada komitmen
     * pagu untuk dilepas; bila sudah approved namun ditolak ulang (jarang),
     * komitmen dikembalikan.
     */
    public function reject(PurchaseOrder $order, User $actor, string $reason, ?Carbon $at = null): PurchaseOrder
    {
        $at ??= now();

        return DB::transaction(function () use ($order, $actor, $reason, $at): PurchaseOrder {
            /** @var PurchaseOrder $locked */
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['submitted', 'approved'], true)) {
                abort(422, 'Hanya PO yang diajukan atau disetujui yang bisa ditolak.');
            }

            if ($locked->status === 'approved') {
                $this->budgets->releaseCommitment(
                    (int) $locked->facility_id,
                    (int) $locked->fund_source_id,
                    (int) now()->year,
                    (float) $locked->total_amount,
                );
            }

            $locked->forceFill([
                'status' => 'rejected',
                'approved_by' => $actor->getKey(),
                'approved_at' => $at,
                'rejection_note' => $reason,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function buildLines(array $items): array
    {
        return array_map(function (array $item): array {
            $qtyPack = (float) $item['qty_pack'];
            $unitPrice = (float) $item['unit_price'];
            $qtyInBase = 1.0;

            if (! empty($item['packaging_id'])) {
                $qtyInBase = (float) DB::table('drug_packagings')->where('id', $item['packaging_id'])->value('qty_in_base');
            }

            return [
                'drug_id' => (int) $item['drug_id'],
                'packaging_id' => $item['packaging_id'] ?? null,
                'qty_pack' => $qtyPack,
                'qty_base' => $qtyPack * $qtyInBase,
                'unit_price' => $unitPrice,
                'subtotal' => $qtyPack * $unitPrice,
                'received_base' => 0,
            ];
        }, array_values($items));
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function persistLines(PurchaseOrder $order, array $lines): void
    {
        foreach ($lines as $line) {
            PurchaseOrderItem::query()->create($line + ['purchase_order_id' => $order->getKey()]);
        }
    }

    private function assertChannelAllowed(Facility $facility, FundSource $fundSource): void
    {
        if ($fundSource->tipe_penyaluran === 'VIA_IFK' && $facility->type !== 'DINKES') {
            abort(422, 'PO VIA_IFK hanya dibuat oleh IFK Dinas; fasilitas lain harus meminta ke IFK.');
        }

        if ($fundSource->tipe_penyaluran === 'SELF_MANAGED') {
            if ($facility->type === 'DINKES') {
                abort(422, 'Sumber dana mandiri tidak dipakai di IFK Dinas.');
            }

            if (! $facility->is_blud) {
                abort(422, 'Sumber dana mandiri hanya untuk fasilitas BLUD.');
            }
        }
    }
}
