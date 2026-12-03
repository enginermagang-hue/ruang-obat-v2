<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FacilityDrugSetting;
use App\Models\FundSource;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\Usage;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function waveOneUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('allows null balance for in-transit ledger rows', function () {
    $ledger = StockLedger::query()->create([
        'facility_id' => (int) Facility::query()->where('code', 'DINKES-01')->value('id'),
        'stock_lot_id' => null,
        'drug_id' => (int) Drug::query()->value('id'),
        'batch_no' => 'TRANSIT-NULL',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => (int) FundSource::query()->where('code', 'DAK')->value('id'),
        'doc_type' => 'TRANSIT_OUT',
        'doc_id' => 1,
        'doc_number' => 'TRANSIT-0001',
        'qty_in_base' => 0,
        'qty_out_base' => 10,
        'balance_after_base' => null,
        'created_by' => (int) User::query()->value('id'),
        'created_at' => now(),
    ]);

    expect($ledger->fresh()->balance_after_base)->toBeNull();
});

it('seeds facility drug settings per active facility', function () {
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('strength', '500')->firstOrFail();
    $facilityCount = Facility::query()->where('is_active', true)->count();

    $settings = FacilityDrugSetting::query()->where('drug_id', $drug->id)->count();

    expect($settings)->toBe($facilityCount)
        ->and((float) FacilityDrugSetting::query()->where('drug_id', $drug->id)->value('min_stock_base'))->toBeGreaterThan(0.0);
});

it('enforces one opname per facility and period', function () {
    $facilityId = (int) Facility::query()->where('code', 'PUSTU-01')->value('id');
    $period = now()->startOfMonth()->toDateString();
    $creator = waveOneUser('operator.pustu@ruang-obat.test');

    $base = [
        'facility_id' => $facilityId,
        'period' => $period,
        'status' => 'draft',
        'reason_required' => true,
        'created_by' => $creator->getKey(),
    ];

    StockOpname::query()->create($base);

    expect(fn () => StockOpname::query()->create($base))->toThrow(QueryException::class);
});

it('records void ledger id when a usage is voided', function () {
    $lot = StockLot::query()->create([
        'facility_id' => (int) Facility::query()->where('code', 'PUSTU-01')->value('id'),
        'drug_id' => (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => 'VOID-LEDGER',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => (int) FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 100,
        'unit_cost' => 1200,
    ]);

    Sanctum::actingAs(waveOneUser('operator.pustu@ruang-obat.test'));

    $usage = $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 20,
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated()->json('data');

    Sanctum::actingAs(waveOneUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/usages/{$usage['id']}/void", ['reason' => 'Salah input'])->assertOk();

    $voidLedger = StockLedger::query()->where('doc_type', 'USAGE_VOID')->firstOrFail();
    $row = Usage::query()->findOrFail($usage['id']);

    expect((int) $row->void_ledger_id)->toBe((int) $voidLedger->id);
});
