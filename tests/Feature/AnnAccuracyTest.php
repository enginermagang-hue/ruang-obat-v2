<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Models\ForecastRun;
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

function annFacility(): int
{
    return (int) Facility::query()->where('code', 'PKM-01')->value('id');
}

function annDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

function annHistory(): void
{
    $lotId = DB::table('stock_lots')->insertGetId([
        'facility_id' => annFacility(),
        'drug_id' => annDrug(),
        'batch_no' => 'ANN-ACCURACY',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 10000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    for ($i = 24; $i >= 1; $i--) {
        DB::table('usages')->insert([
            'facility_id' => annFacility(),
            'stock_lot_id' => $lotId,
            'drug_id' => annDrug(),
            'qty_base' => 40 + (24 - $i) * 1.5,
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

it('trains the ANN within a reasonable MAPE and stores backtest metrics', function () {
    annHistory();

    Sanctum::actingAs(User::query()->where('email', 'apoteker.pkm@ruang-obat.test')->firstOrFail());

    $this->postJson('/api/v1/forecast-models', [
        'facility_id' => annFacility(),
        'drug_id' => annDrug(),
        'hidden_units' => 4,
        'max_epochs' => 200,
        'learning_rate' => 0.1,
        'random_seed' => 7,
        'split_ratio' => 0.7,
    ])->assertCreated();

    $model = ForecastModel::query()->latest('id')->firstOrFail();

    expect($model->status)->toBe('ready')
        ->and($model->mape)->not->toBeNull()
        ->and($model->smape)->not->toBeNull()
        ->and((float) $model->mape)->toBeLessThan(35.0)
        ->and((float) $model->smape)->toBeLessThan(40.0)
        ->and(ForecastRun::query()->where('forecast_model_id', $model->id)->where('run_type', 'TEST')->count())->toBeGreaterThan(0);
});
