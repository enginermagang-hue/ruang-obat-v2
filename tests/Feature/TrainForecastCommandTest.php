<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastDataset;
use App\Models\ForecastModel;
use App\Models\FundSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function trainCmdFacility(): int
{
    return (int) Facility::query()->where('code', 'PKM-01')->value('id');
}

function trainCmdDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

function seedTrainCmdHistory(int $months = 24): void
{
    $facilityId = trainCmdFacility();
    $drugId = trainCmdDrug();
    $fundId = (int) FundSource::query()->where('code', 'DAK')->value('id');

    $lotId = DB::table('stock_lots')->insertGetId([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'batch_no' => 'CMD-LOT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => $fundId,
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    for ($i = $months; $i >= 1; $i--) {
        DB::table('usages')->insert([
            'facility_id' => $facilityId,
            'stock_lot_id' => $lotId,
            'drug_id' => $drugId,
            'qty_base' => 100 + ($months - $i) * 2,
            'unit_label' => 'Poli Umum',
            'activity_type' => 'prescription',
            'fund_source_id' => $fundId,
            'used_at' => Carbon::now()->startOfMonth()->subMonths($i)->addDays(3)->toDateString(),
            'created_by' => User::query()->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('trains a pair synchronously via the artisan command', function () {
    seedTrainCmdHistory();

    $this->artisan('forecast:train', [
        '--facility' => 'PKM-01',
        '--drug' => 'parasetamol|500|TABLET',
        '--sync' => true,
        '--epochs' => 40,
        '--hidden' => 4,
    ])->assertSuccessful();

    $model = ForecastModel::query()->latest('id')->firstOrFail();

    expect($model->status)->toBe('ready')
        ->and($model->architecture)->toBe('12-4-1')
        ->and($model->mape)->not->toBeNull()
        ->and($model->trained_by)->toBeNull()
        ->and(ForecastDataset::query()->whereKey($model->dataset_id)->exists())->toBeTrue();
});

it('skips a pair already trained today unless forced', function () {
    seedTrainCmdHistory();

    $options = [
        '--facility' => 'PKM-01',
        '--drug' => 'parasetamol|500|TABLET',
        '--sync' => true,
        '--epochs' => 20,
    ];

    $this->artisan('forecast:train', $options)->assertSuccessful();
    $this->artisan('forecast:train', $options)->assertSuccessful();

    expect(ForecastModel::query()->count())->toBe(1);

    $this->artisan('forecast:train', $options + ['--force' => true])->assertSuccessful();

    expect(ForecastModel::query()->count())->toBe(2);
});

it('requires facility and drug options without --all', function () {
    $this->artisan('forecast:train')->assertFailed();

    expect(ForecastModel::query()->count())->toBe(0);
});
