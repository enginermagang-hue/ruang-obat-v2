<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Models\ForecastRun;
use App\Models\ForecastTrainLog;
use App\Models\FundSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function forecastUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function forecastFacility(): int
{
    return (int) Facility::query()->where('code', 'PKM-01')->value('id');
}

function forecastDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

/**
 * Membuat riwayat pemakaian bulanan (default 24 bulan) agar ANN bisa dilatih.
 */
function seedUsageHistory(int $months = 24, float $qty = 10.0, float $increment = 0.5): void
{
    $facilityId = forecastFacility();
    $drugId = forecastDrug();

    $lotId = DB::table('stock_lots')->insertGetId([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'batch_no' => 'ANN-LOT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 10000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    for ($i = $months; $i >= 1; $i--) {
        DB::table('usages')->insert([
            'facility_id' => $facilityId,
            'stock_lot_id' => $lotId,
            'drug_id' => $drugId,
            'qty_base' => $qty + ($months - $i) * $increment,
            'unit_label' => 'Poli Umum',
            'activity_type' => 'prescription',
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'used_at' => Carbon::now()->startOfMonth()->subMonths($i)->startOfMonth()->addDays(2)->toDateString(),
            'created_by' => User::query()->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('rejects ANN training when history is under 12 months', function () {
    seedUsageHistory(months: 5);

    Sanctum::actingAs(forecastUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/forecast-models', [
        'facility_id' => forecastFacility(),
        'drug_id' => forecastDrug(),
        'max_epochs' => 20,
    ])->assertStatus(422);

    expect(ForecastModel::query()->count())->toBe(0);
});

it('trains a 12-x-1 model with snapshot, metrics and backtest', function () {
    seedUsageHistory();

    Sanctum::actingAs(forecastUser('apoteker.pkm@ruang-obat.test'));

    $response = $this->postJson('/api/v1/forecast-models', [
        'facility_id' => forecastFacility(),
        'drug_id' => forecastDrug(),
        'hidden_units' => 4,
        'max_epochs' => 60,
        'learning_rate' => 0.1,
        'random_seed' => 42,
        'split_ratio' => 0.7,
    ])->assertCreated();

    $model = ForecastModel::query()->latest('id')->firstOrFail();

    expect($model->status)->toBe('ready')
        ->and($model->architecture)->toBe('12-4-1')
        ->and($model->dataset_id)->not->toBeNull()
        ->and($model->weights_json)->not->toBe('{}')
        ->and((float) $model->mse)->toBeGreaterThanOrEqual(0)
        ->and(ForecastTrainLog::query()->where('forecast_model_id', $model->id)->count())->toBeGreaterThan(0)
        ->and(ForecastRun::query()->where('forecast_model_id', $model->id)->where('run_type', 'TEST')->count())->toBeGreaterThan(0);

    $dataset = $model->dataset;

    expect($dataset->series_json)->toHaveCount(12)
        ->and($dataset->data_hash)->toHaveLength(64);

    expect($response->json('data.status'))->toBe('ready');

    $this->getJson('/api/v1/forecast-models?q=parasetamol')
        ->assertOk()
        ->assertJsonFragment(['id' => $model->id]);

    $this->getJson('/api/v1/forecast-models?q=tidak-ada-obat-ini')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('predicts next month and stores a LIVE run', function () {
    seedUsageHistory();

    Sanctum::actingAs(forecastUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/forecast-models', [
        'facility_id' => forecastFacility(),
        'drug_id' => forecastDrug(),
        'hidden_units' => 4,
        'max_epochs' => 80,
        'random_seed' => 7,
    ])->assertCreated();

    $model = ForecastModel::query()->latest('id')->firstOrFail();

    $run = $this->postJson("/api/v1/forecast-models/{$model->id}/predict")
        ->assertOk()
        ->json('data');

    expect($run['run_type'])->toBe('LIVE')
        ->and((float) $run['predicted_base'])->toBeGreaterThanOrEqual(0);

    $this->getJson('/api/v1/forecast-runs?forecast_model_id='.$model->id)
        ->assertOk()
        ->assertJsonPath('meta.total', fn (int $total): bool => $total >= 2);
});

it('requires train permission for creating models', function () {
    seedUsageHistory();

    Sanctum::actingAs(forecastUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/forecast-models', [
        'facility_id' => forecastFacility(),
        'drug_id' => forecastDrug(),
    ])->assertForbidden();

    Sanctum::actingAs(forecastUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/forecast-models', [
        'facility_id' => Facility::query()->where('code', 'PKM-02')->value('id'),
        'drug_id' => forecastDrug(),
    ])->assertForbidden();
});

it('does not predict with a model that is not ready', function () {
    $model = ForecastModel::query()->create([
        'facility_id' => forecastFacility(),
        'drug_id' => forecastDrug(),
        'dataset_id' => DB::table('forecast_datasets')->insertGetId([
            'facility_id' => forecastFacility(),
            'drug_id' => forecastDrug(),
            'window_start' => now()->subYear()->toDateString(),
            'window_end' => now()->toDateString(),
            'series_json' => json_encode(array_fill(0, 12, 1)),
            'min_value' => 1,
            'max_value' => 2,
            'source' => 'LEDGER',
            'data_hash' => str_repeat('a', 64),
            'created_at' => now(),
        ]),
        'architecture' => '12-12-1',
        'activation' => 'sigmoid',
        'learning_rate' => 0.1,
        'max_epochs' => 100,
        'split_ratio' => 0.7,
        'weights_json' => '{}',
        'status' => 'training',
        'model_version' => 1,
    ]);

    Sanctum::actingAs(forecastUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/forecast-models/{$model->id}/predict")
        ->assertStatus(422);
});
