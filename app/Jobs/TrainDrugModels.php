<?php

namespace App\Jobs;

use App\Models\ForecastModel;
use App\Services\Forecast\ForecastDatasetBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Job malam: melatih model ANN untuk setiap (fasilitas, obat) yang punya
 * histori ≥12 bulan berisi. Satu pasangan = satu job agar tidak memblok queue.
 */
final class TrainDrugModels implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 900;

    public function handle(ForecastDatasetBuilder $builder): void
    {
        $start = Carbon::now()->subMonths(12)->startOfMonth();
        $end = Carbon::now()->startOfMonth();

        $rows = DB::table('usages')
            ->select('facility_id', 'drug_id', 'used_at')
            ->whereNull('voided_at')
            ->whereIn('activity_type', ['prescription', 'procedure', 'outreach'])
            ->whereDate('used_at', '>=', $start->toDateString())
            ->whereDate('used_at', '<', $end->toDateString())
            ->get();

        $months = [];

        foreach ($rows as $row) {
            $key = $row->facility_id.':'.$row->drug_id;
            $months[$key][Carbon::parse($row->used_at)->format('Y-m')] = true;
        }

        $since = Carbon::today()->startOfDay();

        foreach ($months as $key => $periods) {
            if (count($periods) < ForecastDatasetBuilder::MIN_MONTHS) {
                continue;
            }

            [$facilityId, $drugId] = array_map('intval', explode(':', (string) $key));

            $alreadyTrainedToday = ForecastModel::query()
                ->where('facility_id', $facilityId)
                ->where('drug_id', $drugId)
                ->where('status', 'ready')
                ->where('trained_at', '>=', $since)
                ->exists();

            if ($alreadyTrainedToday) {
                continue;
            }

            try {
                $bundle = $builder->build($facilityId, $drugId);

                $version = (int) ForecastModel::query()
                    ->where('facility_id', $facilityId)
                    ->where('drug_id', $drugId)
                    ->max('model_version');

                $model = ForecastModel::query()->create([
                    'facility_id' => $facilityId,
                    'drug_id' => $drugId,
                    'dataset_id' => $bundle['dataset']->getKey(),
                    'architecture' => '12-12-1',
                    'activation' => 'sigmoid',
                    'learning_rate' => 0.1,
                    'max_epochs' => 1000,
                    'split_ratio' => 0.7,
                    'weights_json' => '{}',
                    'status' => 'training',
                    'model_version' => $version + 1,
                ]);

                TrainDrugModel::dispatch((int) $model->getKey(), 0);
            } catch (Throwable) {
                // Lewati pasangan yang datanya tidak memenuhi syarat; job lain tetap jalan.
                continue;
            }
        }
    }
}
