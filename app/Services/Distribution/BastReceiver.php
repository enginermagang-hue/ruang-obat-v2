<?php

namespace App\Services\Distribution;

use App\Models\Bast;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\StockInTransit;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * BAST + selisih susut-kirim (FR-16, BR-07):
 * - DISTRIBUTION_IN masuk sebesar qty SBBK, lalu SHORTAGE keluar sebesar selisih,
 *   sehingga saldo akhir lot = qty diterima dan selisih tetap tercatat (tidak dihapus).
 * - Ledger append-only; dokumen BAST unik per distribusi.
 */
final class BastReceiver
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function receive(User $actor, array $data, ?Carbon $at = null): Bast
    {
        $occurredAt = isset($data['received_at']) ? Carbon::parse((string) $data['received_at']) : ($at ?? now());

        return DB::transaction(function () use ($actor, $data, $occurredAt): Bast {
            /** @var Distribution $distribution */
            $distribution = Distribution::query()
                ->whereKey($data['distribution_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($distribution->status, ['in_transit', 'issued'], true)) {
                abort(422, 'Distribusi ini tidak dalam status in-transit.');
            }

            if ($distribution->bast()->exists()) {
                abort(422, 'BAST untuk distribusi ini sudah dibuat.');
            }

            $bast = Bast::query()->create([
                'facility_id' => $distribution->from_facility_id,
                'distribution_id' => $distribution->getKey(),
                'bast_number' => DocumentNumberGenerator::next((int) $distribution->to_facility_id, 'BAST'),
                'received_by' => $actor->getKey(),
                'received_at' => $occurredAt,
                'signed_file_path' => $data['signed_file_path'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->getKey(),
            ]);

            $allReceived = true;

            foreach ($data['items'] as $line) {
                /** @var DistributionItem $item */
                $item = DistributionItem::query()
                    ->whereKey($line['distribution_item_id'])
                    ->where('distribution_id', $distribution->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $issued = (float) $item->qty_issued_base;
                $received = (float) $line['qty_received_base'];

                if ($received > $issued) {
                    abort(422, 'Jumlah diterima tidak boleh melebihi jumlah SBBK.');
                }

                $shortage = $issued - $received;
                $lot = $this->lockDestinationLot($distribution, $item, $occurredAt);

                $previous = (float) $lot->qty_on_hand_base;

                StockLedger::query()->create([
                    'facility_id' => $distribution->to_facility_id,
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $item->drug_id,
                    'batch_no' => $item->batch_no,
                    'expired_date' => $item->expired_date,
                    'fund_source_id' => $item->fund_source_id,
                    'doc_type' => 'DISTRIBUTION_IN',
                    'doc_id' => $bast->getKey(),
                    'doc_number' => $bast->bast_number,
                    'qty_in_base' => $issued,
                    'qty_out_base' => 0,
                    'balance_after_base' => $previous + $issued,
                    'reason' => null,
                    'created_by' => $actor->getKey(),
                    'created_at' => $occurredAt,
                ]);

                if ($shortage > 0) {
                    $allReceived = false;

                    StockLedger::query()->create([
                        'facility_id' => $distribution->to_facility_id,
                        'stock_lot_id' => $lot->getKey(),
                        'drug_id' => $item->drug_id,
                        'batch_no' => $item->batch_no,
                        'expired_date' => $item->expired_date,
                        'fund_source_id' => $item->fund_source_id,
                        'doc_type' => 'SHORTAGE',
                        'doc_id' => $bast->getKey(),
                        'doc_number' => $bast->bast_number,
                        'qty_in_base' => 0,
                        'qty_out_base' => $shortage,
                        'balance_after_base' => $previous + $received,
                        'reason' => 'Susut kirim SBBK '.$distribution->sbbk_number,
                        'created_by' => $actor->getKey(),
                        'created_at' => $occurredAt,
                    ]);

                    DB::table('bast_discrepancies')->insert([
                        'bast_id' => $bast->getKey(),
                        'distribution_item_id' => $item->getKey(),
                        'qty_short_base' => $shortage,
                        'reason' => $line['discrepancy_reason'] ?? 'short_shipped',
                        'notes' => $line['discrepancy_notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $item->forceFill(['qty_received_base' => $received])->save();

                $lot->forceFill([
                    'qty_on_hand_base' => $previous + $received,
                    'unit_cost' => $item->unit_cost,
                    'last_movement_at' => $occurredAt,
                ])->save();

                /** @var StockInTransit|null $transit */
                $transit = StockInTransit::query()
                    ->where('distribution_item_id', $item->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($transit !== null) {
                    $issuedAt = $transit->issued_at === null ? null : Carbon::parse($transit->issued_at);

                    $transit->forceFill([
                        'status' => $shortage > 0 ? 'shortage' : 'received',
                        'received_at' => $occurredAt,
                        'days_in_transit' => $issuedAt === null ? 0 : (int) $issuedAt->startOfDay()->diffInDays($occurredAt->copy()->startOfDay()),
                    ])->save();
                }
            }

            $distribution->forceFill([
                'status' => $allReceived ? 'received' : 'partially_received',
            ])->save();

            if ($distribution->request_id !== null) {
                DB::table('stock_requests')->where('id', $distribution->request_id)
                    ->update(['status' => 'received', 'updated_at' => now()]);
            }

            return $bast->refresh();
        });
    }

    private function lockDestinationLot(Distribution $distribution, DistributionItem $item, Carbon $occurredAt): StockLot
    {
        $lot = StockLot::query()
            ->where('facility_id', $distribution->to_facility_id)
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
            'facility_id' => $distribution->to_facility_id,
            'drug_id' => $item->drug_id,
            'batch_no' => $item->batch_no,
            'expired_date' => $item->expired_date,
            'fund_source_id' => $item->fund_source_id,
            'state' => 'AVAILABLE',
            'qty_on_hand_base' => 0,
            'unit_cost' => $item->unit_cost,
            'last_movement_at' => $occurredAt,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ]);

        return StockLot::query()->whereKey($lot->getKey())->lockForUpdate()->firstOrFail();
    }
}
