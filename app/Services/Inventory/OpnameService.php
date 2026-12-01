<?php

namespace App\Services\Inventory;

use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\StockOpnameLine;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Opname berjenjang (FR-22, BR-06):
 * - Pustu: pending → disetujui PKM (pembuat ≠ penyetuju).
 * - Saldo baru berubah saat approve, lewat ledger OPNAME_ADJ.
 * - diff = fisik − sistem (snapshot saat pembuatan dokumen) diterapkan ke saldo berjalan.
 */
final class OpnameService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): StockOpname
    {
        return DB::transaction(function () use ($actor, $data): StockOpname {
            $opname = StockOpname::query()->create([
                'facility_id' => (int) $data['facility_id'],
                'period' => $data['period'],
                'status' => 'draft',
                'reason_required' => true,
                'created_by' => $actor->getKey(),
            ]);

            $this->replaceLines($opname, $data);

            return $opname->refresh();
        });
    }

    /**
     * Ubah draft opname: baris diganti dan snapshot sistem dihitung ulang.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(StockOpname $opname, array $data): StockOpname
    {
        return DB::transaction(function () use ($opname, $data): StockOpname {
            if ($opname->status !== 'draft') {
                abort(422, 'Hanya opname draft yang bisa diubah.');
            }

            $opname->forceFill([
                'facility_id' => (int) $data['facility_id'],
                'period' => $data['period'],
            ])->save();

            $opname->lines()->delete();
            $this->replaceLines($opname, $data);

            return $opname->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function replaceLines(StockOpname $opname, array $data): void
    {
        foreach ((array) $data['lines'] as $line) {
            if (! is_array($line)) {
                continue;
            }

            /** @var StockLot $lot */
            $lot = StockLot::query()->whereKey($line['stock_lot_id'])->firstOrFail();

            if ((int) $lot->facility_id !== (int) $data['facility_id']) {
                abort(422, 'Baris opname memuat lot dari fasilitas lain.');
            }

            $system = (float) $lot->qty_on_hand_base;
            $physical = (float) $line['physical_qty_base'];

            StockOpnameLine::query()->create([
                'opname_id' => $opname->getKey(),
                'stock_lot_id' => $lot->getKey(),
                'system_qty_base' => $system,
                'physical_qty_base' => $physical,
                'diff_base' => $physical - $system,
                'reason' => (string) ($line['reason'] ?? ''),
                'photo_path' => $line['photo_path'] ?? null,
            ]);
        }
    }

    public function submit(StockOpname $opname): StockOpname
    {
        if ($opname->status !== 'draft') {
            abort(422, 'Hanya opname draft yang bisa diajukan.');
        }

        $opname->forceFill(['status' => 'pending'])->save();

        return $opname->refresh();
    }

    public function approve(StockOpname $opname, User $actor, ?Carbon $at = null): StockOpname
    {
        $at ??= now();

        return DB::transaction(function () use ($opname, $actor, $at): StockOpname {
            /** @var StockOpname $locked */
            $locked = StockOpname::query()->whereKey($opname->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                abort(422, 'Hanya opname pending yang bisa disetujui.');
            }

            foreach ($locked->lines()->get() as $line) {
                /** @var StockOpnameLine $line */
                /** @var StockLot $lot */
                $lot = StockLot::query()->whereKey($line->stock_lot_id)->lockForUpdate()->firstOrFail();

                $current = (float) $lot->qty_on_hand_base;
                $diff = (float) $line->diff_base;

                // Baris tanpa selisih tidak perlu menulis mutasi ledger.
                if (abs($diff) < 0.0001) {
                    continue;
                }

                $newBalance = $current + $diff;

                if ($newBalance < 0) {
                    abort(422, 'Selisih opname membuat saldo negatif.');
                }

                StockLedger::query()->create([
                    'facility_id' => $locked->facility_id,
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $lot->drug_id,
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $lot->expired_date,
                    'fund_source_id' => $lot->fund_source_id,
                    'doc_type' => 'OPNAME_ADJ',
                    'doc_id' => $locked->getKey(),
                    'doc_number' => 'OPN-'.str_pad((string) $locked->getKey(), 6, '0', STR_PAD_LEFT),
                    'qty_in_base' => max($diff, 0),
                    'qty_out_base' => max(-$diff, 0),
                    'balance_after_base' => $newBalance,
                    'reason' => $line->reason,
                    'created_by' => $actor->getKey(),
                    'created_at' => $at,
                ]);

                StockLot::query()->whereKey($lot->getKey())->update([
                    'qty_on_hand_base' => $newBalance,
                    'last_movement_at' => $at,
                    'updated_at' => $at,
                ]);
            }

            $locked->forceFill([
                'status' => 'approved',
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    public function reject(StockOpname $opname, User $actor): StockOpname
    {
        if ($opname->status !== 'pending') {
            abort(422, 'Hanya opname pending yang bisa ditolak.');
        }

        $opname->forceFill([
            'status' => 'rejected',
            'approved_by' => $actor->getKey(),
        ])->save();

        return $opname->refresh();
    }
}
