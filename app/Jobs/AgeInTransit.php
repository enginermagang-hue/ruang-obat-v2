<?php

namespace App\Jobs;

use App\Models\StockInTransit;
use App\Support\AuditLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Job harian: hitung aging In-Transit dan tandai yang melewati SLA 7 hari.
 * Stok tidak diubah — hanya peringatan (AGENTS: aging In-Transit > 7 hari alert).
 */
final class AgeInTransit implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public int $slaDays = 7;

    public function handle(): void
    {
        $today = Carbon::today();

        StockInTransit::query()
            ->where('status', 'in_transit')
            ->whereNotNull('issued_at')
            ->chunkById(100, function ($rows) use ($today): void {
                foreach ($rows as $row) {
                    $issuedAt = Carbon::parse($row->issued_at);
                    $days = (int) $issuedAt->startOfDay()->diffInDays($today->copy(), false);
                    $days = max(0, $days);

                    $row->forceFill(['days_in_transit' => $days])->save();

                    if ($days <= $this->slaDays) {
                        continue;
                    }

                    $alreadyLogged = DB::table('audit_logs')
                        ->where('event', 'transit.aging')
                        ->where('subject_type', $row->getMorphClass())
                        ->where('subject_id', $row->getKey())
                        ->whereDate('created_at', $today->toDateString())
                        ->exists();

                    if (! $alreadyLogged) {
                        AuditLogger::write('DISTRIBUTION', 'transit.aging', $row, null, [
                            'days_in_transit' => $days,
                            'sla_days' => $this->slaDays,
                        ]);
                    }
                }
            });
    }
}
