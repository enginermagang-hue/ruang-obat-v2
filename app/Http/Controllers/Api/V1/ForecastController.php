<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\ForecastModelRequest;
use App\Jobs\TrainDrugModel;
use App\Models\ForecastModel;
use App\Models\ForecastRun;
use App\Services\Forecast\AnnNetwork;
use App\Services\Forecast\ForecastDatasetBuilder;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ForecastController extends ApiController
{
    public function __construct(private readonly ForecastDatasetBuilder $builder) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ForecastModel::class);

        $query = FacilityQuery::apply(ForecastModel::query()->with(['drug', 'facility']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')))
            ->when($request->filled('drug_id'), fn ($q) => $q->where('drug_id', (int) $request->query('drug_id')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('drug', function ($drug) use ($term): void {
                    $drug->where('generic_name', 'like', $term)
                        ->orWhere('brand_name', 'like', $term);
                });
            });

        return $this->paginated(
            $this->applySort($query, $request, ['id', 'trained_at', 'mape'], 'id')->paginate($this->perPage($request))
        );
    }

    public function store(ForecastModelRequest $request): JsonResponse
    {
        $this->authorize('create', ForecastModel::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang melatih model fasilitas ini.'
        );

        // Snapshot data latih dibuat lebih dulu (wajib audit) sekaligus validasi histori ≥ 12 bulan.
        $bundle = $this->builder->build((int) $data['facility_id'], (int) $data['drug_id']);

        $model = ForecastModel::query()->create([
            'facility_id' => (int) $data['facility_id'],
            'drug_id' => (int) $data['drug_id'],
            'dataset_id' => $bundle['dataset']->getKey(),
            'architecture' => '12-'.((int) ($data['hidden_units'] ?? 12)).'-1',
            'activation' => 'sigmoid',
            'learning_rate' => (float) ($data['learning_rate'] ?? 0.1),
            'max_epochs' => (int) ($data['max_epochs'] ?? 1000),
            'target_error' => isset($data['target_error']) ? (float) $data['target_error'] : null,
            'split_ratio' => (float) ($data['split_ratio'] ?? 0.7),
            'random_seed' => isset($data['random_seed']) ? (int) $data['random_seed'] : null,
            'weights_json' => '{}',
            'status' => 'training',
            'model_version' => $this->peekNextVersion((int) $data['facility_id'], (int) $data['drug_id']),
        ]);

        AuditLogger::write('MASTER', 'forecast.queued', $model, null, ['status' => 'training']);

        TrainDrugModel::dispatch(
            (int) $model->getKey(),
            (int) $request->user()->getKey(),
            ['hidden_units' => (int) ($data['hidden_units'] ?? 12)],
        );

        return $this->created($model->fresh()->load('drug')->toArray());
    }

    public function show(ForecastModel $forecastModel): JsonResponse
    {
        $this->authorize('view', $forecastModel);

        return $this->ok($forecastModel->load(['drug', 'dataset', 'trainLogs', 'runs'])->toArray());
    }

    public function predict(ForecastModel $forecastModel): JsonResponse
    {
        $this->authorize('view', $forecastModel);

        if ($forecastModel->status !== 'ready') {
            return response()->json(['message' => 'Model belum siap (status: '.$forecastModel->status.').'], 422);
        }

        $bundle = $this->builder->build((int) $forecastModel->facility_id, (int) $forecastModel->drug_id);
        $min = (float) $forecastModel->dataset->min_value;
        $max = (float) $forecastModel->dataset->max_value;

        $payload = json_decode((string) $forecastModel->weights_json, true, 512, JSON_THROW_ON_ERROR);
        $network = AnnNetwork::fromArray($payload);

        $input = array_map(
            fn (float $value): float => AnnNetwork::normalize($value, $min, $max),
            $bundle['series']
        );

        $predicted = AnnNetwork::denormalize($network->predict($input), $min, $max);

        $run = ForecastRun::query()->updateOrCreate(
            [
                'forecast_model_id' => $forecastModel->getKey(),
                'period_month' => Carbon::now()->startOfMonth()->addMonth()->toDateString(),
                'run_type' => 'LIVE',
            ],
            [
                'facility_id' => $forecastModel->facility_id,
                'drug_id' => $forecastModel->drug_id,
                'predicted_base' => round(max(0, $predicted), 4),
                'actual_base' => null,
                'error_pct' => null,
                'created_at' => now(),
            ],
        );

        AuditLogger::write('MASTER', 'forecast.predicted', $forecastModel, null, ['predicted_base' => $run->predicted_base]);

        return $this->ok($run->toArray());
    }

    public function runs(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ForecastModel::class);

        $query = FacilityQuery::apply(ForecastRun::query(), $request->user())
            ->when($request->filled('forecast_model_id'), fn ($q) => $q->where('forecast_model_id', (int) $request->query('forecast_model_id')))
            ->when($request->filled('run_type'), fn ($q) => $q->where('run_type', $request->string('run_type')));

        return $this->paginated(
            $this->applySort($query, $request, ['id', 'period_month'], 'period_month')->paginate($this->perPage($request))
        );
    }

    private function peekNextVersion(int $facilityId, int $drugId): int
    {
        $max = (int) ForecastModel::query()
            ->where('facility_id', $facilityId)
            ->where('drug_id', $drugId)
            ->max('model_version');

        return $max + 1;
    }
}
