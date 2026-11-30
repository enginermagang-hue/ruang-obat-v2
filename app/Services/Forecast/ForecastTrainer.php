<?php

namespace App\Services\Forecast;

use App\Models\ForecastModel;
use App\Models\ForecastRun;
use App\Models\ForecastTrainLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Training ANN 12-x-1: split 70/30, early-stop opsional, log epoch,
 * metrik MSE/RMSE/MAPE/SMAPE, dan backtest pada data uji (forecast_runs TEST).
 */
final class ForecastTrainer
{
    public function __construct(private readonly ForecastDatasetBuilder $builder) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function train(ForecastModel $model, ?User $actor, array $params = []): ForecastModel
    {
        $model->forceFill(['status' => 'training'])->save();

        try {
            $bundle = $this->builder->historyFor((int) $model->facility_id, (int) $model->drug_id, isset($params['as_of']) ? Carbon::parse((string) $params['as_of']) : null);

            $history = $bundle['history'];
            $min = $model->dataset === null ? $bundle['min'] : (float) $model->dataset->min_value;
            $max = $model->dataset === null ? $bundle['max'] : (float) $model->dataset->max_value;

            $samples = [];
            $targets = [];

            for ($i = 0; $i + 12 < count($history); $i++) {
                $window = array_slice($history, $i, 12);
                $samples[] = array_map(fn (float $v): float => AnnNetwork::normalize($v, $min, $max), $window);
                $targets[] = AnnNetwork::normalize($history[$i + 12], $min, $max);
            }

            if (count($samples) < 2) {
                throw new \RuntimeException('Histori minimal 13 bulan diperlukan untuk membentuk pasangan latih.');
            }

            $split = (int) floor(count($samples) * (float) $model->split_ratio);
            $split = max(1, min($split, count($samples) - 1));

            $trainSamples = array_slice($samples, 0, $split);
            $trainTargets = array_slice($targets, 0, $split);
            $testSamples = array_slice($samples, $split);
            $testTargets = array_slice($targets, $split);

            $hidden = (int) ($params['hidden_units'] ?? 12);
            $layers = [12, $hidden, 1];

            $network = new AnnNetwork(
                $layers,
                (float) $model->learning_rate,
                (int) $model->max_epochs,
                $model->target_error === null ? null : (float) $model->target_error,
                $model->random_seed === null ? null : (int) $model->random_seed,
            );

            $logEvery = max(1, intdiv((int) $model->max_epochs, 20));
            $logs = [];

            $mse = $network->train($trainSamples, $trainTargets, function (int $epoch, float $error) use (&$logs, $logEvery): void {
                if ($epoch % $logEvery === 0) {
                    $logs[] = ['epoch' => $epoch, 'mse' => $error];
                }
            });

            $predictions = [];
            $actuals = [];

            foreach ($testSamples as $index => $sample) {
                $predictions[] = AnnNetwork::denormalize($network->predict($sample), $min, $max);
                $actuals[] = AnnNetwork::denormalize($testTargets[$index], $min, $max);
            }

            $metrics = $this->metrics($actuals, $predictions);

            $model->forceFill([
                'architecture' => '12-'.$hidden.'-1',
                'activation' => 'sigmoid',
                'weights_json' => json_encode($network->toArray(), JSON_THROW_ON_ERROR),
                'mse' => $metrics['mse'],
                'rmse' => $metrics['rmse'],
                'mape' => $metrics['mape'],
                'smape' => $metrics['smape'],
                'model_version' => $model->model_version > 0
                    ? (int) $model->model_version
                    : $this->nextVersion((int) $model->facility_id, (int) $model->drug_id),
                'status' => 'ready',
                'failure_reason' => null,
                'trained_by' => $actor?->getKey(),
                'trained_at' => now(),
            ])->save();

            foreach ($logs as $log) {
                ForecastTrainLog::query()->create([
                    'forecast_model_id' => $model->getKey(),
                    'epoch' => (int) $log['epoch'],
                    'mse' => $log['mse'],
                    'learning_rate' => $model->learning_rate,
                    'logged_at' => now(),
                ]);
            }

            $this->storeBacktest($model, $testSamples, $testTargets, $min, $max, $network);

            return $model->refresh();
        } catch (Throwable $exception) {
            $model->forceFill([
                'status' => 'failed',
                'failure_reason' => mb_substr($exception->getMessage(), 0, 255),
            ])->save();

            throw $exception;
        }
    }

    /**
     * @param  array<int, float>  $actuals
     * @param  array<int, float>  $predictions
     * @return array{mse: float, rmse: float, mape: float|null, smape: float|null}
     */
    private function metrics(array $actuals, array $predictions): array
    {
        $n = max(1, count($actuals));
        $sumSquared = 0.0;
        $sumApe = 0.0;
        $sumSmape = 0.0;
        $apeCount = 0;

        foreach ($actuals as $index => $actual) {
            $predicted = $predictions[$index];
            $sumSquared += ($actual - $predicted) ** 2;

            if ($actual > 0) {
                $sumApe += abs(($actual - $predicted) / $actual);
                $apeCount++;
            }

            $denominator = abs($actual) + abs($predicted);
            $sumSmape += $denominator > 0 ? abs($actual - $predicted) / $denominator : 0;
        }

        return [
            'mse' => round($sumSquared / $n, 6),
            'rmse' => round(sqrt($sumSquared / $n), 6),
            'mape' => $apeCount > 0 ? round(($sumApe / $apeCount) * 100, 2) : null,
            'smape' => round(($sumSmape / $n) * 100, 2),
        ];
    }

    /**
     * @param  array<int, array<int, float>>  $samples
     * @param  array<int, float>  $targets
     */
    private function storeBacktest(ForecastModel $model, array $samples, array $targets, float $min, float $max, AnnNetwork $network): void
    {
        $period = Carbon::now()->startOfMonth()->subMonths(count($targets));

        foreach ($samples as $index => $sample) {
            $predicted = AnnNetwork::denormalize($network->predict($sample), $min, $max);
            $actual = AnnNetwork::denormalize($targets[$index], $min, $max);

            ForecastRun::query()->updateOrCreate(
                [
                    'forecast_model_id' => $model->getKey(),
                    'period_month' => $period->copy()->addMonths($index)->toDateString(),
                    'run_type' => 'TEST',
                ],
                [
                    'facility_id' => $model->facility_id,
                    'drug_id' => $model->drug_id,
                    'predicted_base' => round($predicted, 4),
                    'actual_base' => round($actual, 4),
                    'error_pct' => $actual > 0 ? round(abs(($actual - $predicted) / $actual) * 100, 2) : null,
                    'created_at' => now(),
                ],
            );
        }
    }

    private function nextVersion(int $facilityId, int $drugId): int
    {
        $max = (int) DB::table('forecast_models')
            ->where('facility_id', $facilityId)
            ->where('drug_id', $drugId)
            ->max('model_version');

        return $max + 1;
    }
}
