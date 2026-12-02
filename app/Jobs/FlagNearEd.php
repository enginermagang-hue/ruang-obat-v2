<?php

namespace App\Jobs;

use App\Models\QuarantineLot;
use App\Models\StockLot;
use App\Notifications\NotificationDispatcher;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Job harian (FR-20/FR-22b):
 * - Lot ED lewat → karantina otomatis (bukan hapus), label unik.
 * - Lot mendekati ED → dicatat sebagai peringatan (flagging), stok tidak diubah.
 * Idempoten: lot yang sudah QUARANTINE tidak diproses ulang.
 */
final class FlagNearEd implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public function handle(): void
    {
        $today = Carbon::today();

        StockLot::query()
            ->where('state', 'AVAILABLE')
            ->where('qty_on_hand_base', '>', 0)
            ->whereDate('expired_date', '<', $today->toDateString())
            ->chunkById(100, function ($lots): void {
                foreach ($lots as $lot) {
                    $this->quarantine($lot);
                }
            });

        StockLot::query()
            ->where('state', 'AVAILABLE')
            ->where('qty_on_hand_base', '>', 0)
            ->whereDate('expired_date', '>=', $today->toDateString())
            ->whereDate('expired_date', '<=', $today->copy()->addMonths(12)->toDateString())
            ->with('drug')
            ->chunkById(100, function ($lots) use ($today): void {
                foreach ($lots as $lot) {
                    $threshold = (int) $lot->drug->near_ed_months;
                    $limit = $today->copy()->addMonths($threshold);

                    if (Carbon::parse($lot->expired_date)->gt($limit)) {
                        continue;
                    }

                    $alreadyLogged = DB::table('audit_logs')
                        ->where('event', 'stock.near_ed')
                        ->where('subject_type', $lot->getMorphClass())
                        ->where('subject_id', $lot->getKey())
                        ->whereDate('created_at', $today->toDateString())
                        ->exists();

                    if (! $alreadyLogged) {
                        AuditLogger::write('MASTER', 'stock.near_ed', $lot, null, [
                            'expired_date' => (string) $lot->expired_date,
                            'days_left' => (int) $today->diffInDays(Carbon::parse($lot->expired_date)),
                            'near_ed_months' => $threshold,
                        ]);

                        app(NotificationDispatcher::class)->notifyFacilityAudience(
                            [(int) $lot->facility_id],
                            'stock.read',
                            'near_ed',
                            'notifications.near_ed.near_title',
                            'notifications.near_ed.near_body',
                            [
                                'batch' => (string) $lot->batch_no,
                                'drug' => (string) ($lot->drug ? $lot->drug->generic_name : ''),
                                'date' => (string) $lot->expired_date,
                            ],
                            '/stok/'.$lot->getKey(),
                            'warning',
                            $lot,
                        );
                    }
                }
            });
    }

    private function quarantine(StockLot $lot): void
    {
        if (QuarantineLot::query()->where('stock_lot_id', $lot->getKey())->exists()) {
            return;
        }

        DB::transaction(function () use ($lot): void {
            $lot->forceFill(['state' => 'QUARANTINE'])->save();

            $quarantine = QuarantineLot::query()->create([
                'stock_lot_id' => $lot->getKey(),
                'facility_id' => $lot->facility_id,
                'reason' => 'expired',
                'quarantined_at' => now(),
                'label_code' => DocumentNumberGenerator::next((int) $lot->facility_id, 'QRN'),
            ]);

            AuditLogger::write('MASTER', 'stock.auto_quarantined', $quarantine, null, [
                'reason' => 'expired',
                'expired_date' => (string) $lot->expired_date,
            ], $quarantine->label_code);

            app(NotificationDispatcher::class)->notifyFacilityAudience(
                [(int) $lot->facility_id],
                'stock.read',
                'near_ed',
                'notifications.near_ed.expired_title',
                'notifications.near_ed.expired_body',
                [
                    'batch' => (string) $lot->batch_no,
                    'drug' => (string) ($lot->drug ? $lot->drug->generic_name : ''),
                    'date' => (string) $lot->expired_date,
                ],
                '/stok/'.$lot->getKey(),
                'danger',
                $lot,
            );
        });
    }
}
