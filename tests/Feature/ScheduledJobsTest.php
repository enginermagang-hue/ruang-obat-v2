<?php

use App\Jobs\AgeInTransit;
use App\Jobs\FlagNearEd;
use App\Jobs\TrainDrugModels;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Models\FundSource;
use App\Models\QuarantineLot;
use App\Models\StockInTransit;
use App\Models\StockLot;
use App\Models\User;
use App\Services\Forecast\ForecastDatasetBuilder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function jobFacility(string $code = 'PKM-01'): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function jobDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

function jobLot(int $facilityId, string $batch, string $expiredDate, float $qty = 100.0): StockLot
{
    return StockLot::query()->create([
        'facility_id' => $facilityId,
        'drug_id' => jobDrug(),
        'batch_no' => $batch,
        'expired_date' => $expiredDate,
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1000,
    ]);
}

function jobUsageHistory(int $facilityId, int $months = 24, float $qty = 12.0): void
{
    $lotId = DB::table('stock_lots')->insertGetId([
        'facility_id' => $facilityId,
        'drug_id' => jobDrug(),
        'batch_no' => 'HIST-LOT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    for ($i = $months; $i >= 1; $i--) {
        DB::table('usages')->insert([
            'facility_id' => $facilityId,
            'stock_lot_id' => $lotId,
            'drug_id' => jobDrug(),
            'qty_base' => $qty + ($months - $i) * 0.4,
            'unit_label' => 'Poli Umum',
            'activity_type' => 'prescription',
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'used_at' => Carbon::now()->startOfMonth()->subMonths($i)->startOfMonth()->addDays(3)->toDateString(),
            'created_by' => User::query()->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('quarantines expired lots and flags near-expiry without changing stock', function () {
    $facilityId = jobFacility();

    $expired = jobLot($facilityId, 'EXP-01', Carbon::yesterday()->toDateString());
    $near = jobLot($facilityId, 'NEAR-01', Carbon::today()->addMonths(3)->toDateString());
    $far = jobLot($facilityId, 'FAR-01', Carbon::today()->addYears(2)->toDateString());

    (new FlagNearEd)->handle();

    expect(StockLot::query()->find($expired->id)->state)->toBe('QUARANTINE')
        ->and(QuarantineLot::query()->where('stock_lot_id', $expired->id)->exists())->toBeTrue()
        ->and(StockLot::query()->find($near->id)->state)->toBe('AVAILABLE')
        ->and((float) StockLot::query()->find($near->id)->qty_on_hand_base)->toBe(100.0)
        ->and(StockLot::query()->find($far->id)->state)->toBe('AVAILABLE');

    expect(DB::table('audit_logs')->where('event', 'stock.auto_quarantined')->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('event', 'stock.near_ed')->count())->toBe(1);

    // Idempoten: run kedua tidak menggandakan karantina/peringatan.
    (new FlagNearEd)->handle();

    expect(QuarantineLot::query()->where('stock_lot_id', $expired->id)->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('event', 'stock.auto_quarantined')->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('event', 'stock.near_ed')->count())->toBe(1);
});

it('flags in-transit aging over the SLA', function () {
    $pkm = jobFacility('PKM-01');
    $pustu = jobFacility('PUSTU-01');

    $distributionId = DB::table('distributions')->insertGetId([
        'from_facility_id' => $pkm,
        'to_facility_id' => $pustu,
        'sbbk_number' => 'SBBK-AGING-01',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'status' => 'in_transit',
        'issued_by' => User::query()->value('id'),
        'issued_at' => now()->subDays(10),
        'total_value' => 1000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $itemId = DB::table('distribution_items')->insertGetId([
        'distribution_id' => $distributionId,
        'drug_id' => jobDrug(),
        'batch_no' => 'TRANSIT-BATCH',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'qty_issued_base' => 50,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    StockInTransit::query()->create([
        'distribution_id' => $distributionId,
        'distribution_item_id' => $itemId,
        'from_facility_id' => $pkm,
        'to_facility_id' => $pustu,
        'drug_id' => jobDrug(),
        'batch_no' => 'TRANSIT-BATCH',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'qty_base' => 50,
        'status' => 'in_transit',
        'issued_at' => now()->subDays(10),
    ]);

    (new AgeInTransit)->handle();

    $row = StockInTransit::query()->where('distribution_id', $distributionId)->firstOrFail();

    expect($row->days_in_transit)->toBe(10)
        ->and(DB::table('audit_logs')->where('event', 'transit.aging')->count())->toBe(1);

    (new AgeInTransit)->handle();

    expect(DB::table('audit_logs')->where('event', 'transit.aging')->count())->toBe(1);
});

it('trains models nightly for pairs with enough history', function () {
    $facilityId = jobFacility();
    jobUsageHistory($facilityId);

    (new TrainDrugModels)->handle(app(ForecastDatasetBuilder::class));

    $model = ForecastModel::query()->where('facility_id', $facilityId)->latest('id')->first();

    expect($model)->not->toBeNull()
        ->and($model->status)->toBe('ready')
        ->and($model->trained_by)->toBeNull()
        ->and($model->model_version)->toBe(1);

    // Idempoten dalam hari yang sama: tidak membuat model baru lagi.
    (new TrainDrugModels)->handle(app(ForecastDatasetBuilder::class));

    expect(ForecastModel::query()->where('facility_id', $facilityId)->count())->toBe(1);
});

it('registers the daily schedule', function () {
    $events = collect(app(Schedule::class)->events());

    expect($events)->toHaveCount(3)
        ->and($events->pluck('description')->filter())->toHaveCount(3);
});
