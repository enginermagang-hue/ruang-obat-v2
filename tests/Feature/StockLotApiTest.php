<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function stockLotUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function stockLotFixture(string $facilityCode, float $qty, string $batch, string $expiredDate): StockLot
{
    return StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => $expiredDate,
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1200,
        'last_movement_at' => now()->subDays(2),
    ]);
}

it('scopes the stock list to visible facilities', function () {
    stockLotFixture('PKM-01', 100, 'PKM-LOT', now()->addMonths(3)->toDateString());
    stockLotFixture('PUSTU-01', 50, 'PUSTU-LOT', now()->addMonths(3)->toDateString());
    stockLotFixture('PKM-02', 70, 'PKM2-LOT', now()->addMonths(3)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_no', 'PKM-LOT')
        ->assertJsonPath('data.0.drug.generic_name', 'parasetamol');

    Sanctum::actingAs(stockLotUser('apoteker.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    Sanctum::actingAs(stockLotUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('filters by facility for dinas but keeps isolation for facility users', function () {
    stockLotFixture('PKM-01', 100, 'PKM-FILTER', now()->addMonths(3)->toDateString());
    stockLotFixture('PUSTU-01', 50, 'PUSTU-FILTER', now()->addMonths(3)->toDateString());

    $pkmId = Facility::query()->where('code', 'PKM-01')->value('id');
    $pustuId = Facility::query()->where('code', 'PUSTU-01')->value('id');

    Sanctum::actingAs(stockLotUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots?facility_id='.$pkmId)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_no', 'PKM-FILTER');

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots?facility_id='.$pustuId)
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('excludes empty lots by default and filters by expired bucket', function () {
    stockLotFixture('PKM-01', 100, 'LOT-OK', now()->addMonths(18)->toDateString());
    stockLotFixture('PKM-01', 25, 'LOT-NEAR', now()->addMonths(3)->toDateString());
    stockLotFixture('PKM-01', 10, 'LOT-EXPIRED', now()->subMonth()->toDateString());
    stockLotFixture('PKM-01', 0, 'LOT-EMPTY', now()->addMonths(3)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/v1/stock-lots?has_stock=0')
        ->assertOk()
        ->assertJsonPath('meta.total', 4);

    $this->getJson('/api/v1/stock-lots?ed=near6')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_no', 'LOT-NEAR');

    $this->getJson('/api/v1/stock-lots?ed=expired')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_no', 'LOT-EXPIRED');
});

it('searches by drug name, kfa code, or batch number', function () {
    stockLotFixture('PKM-01', 100, 'BATCH-SEARCH-01', now()->addMonths(9)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots?q=BATCH-SEARCH')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/stock-lots?q=parasetamol')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/stock-lots?q=tidak-ada')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('sorts by expiry and falls back to the default for unknown columns', function () {
    stockLotFixture('PKM-01', 100, 'LOT-FAR', now()->addMonths(20)->toDateString());
    stockLotFixture('PKM-01', 100, 'LOT-CLOSE', now()->addMonths(2)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots?sort=expired_date&direction=asc')
        ->assertOk()
        ->assertJsonPath('data.0.batch_no', 'LOT-CLOSE');

    $this->getJson('/api/v1/stock-lots?sort=drop_table')
        ->assertOk()
        ->assertJsonPath('data.0.batch_no', 'LOT-CLOSE');
});

it('shows a lot with its latest ledger entries and blocks cross-facility reads', function () {
    $lot = stockLotFixture('PUSTU-01', 40, 'PUSTU-LEDGER', now()->addMonths(8)->toDateString());

    StockLedger::query()->create([
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'batch_no' => $lot->batch_no,
        'expired_date' => $lot->expired_date,
        'fund_source_id' => $lot->fund_source_id,
        'doc_type' => 'RECEIPT',
        'doc_id' => 1,
        'doc_number' => 'RCV-TEST-0001',
        'qty_in_base' => 40,
        'qty_out_base' => 0,
        'balance_after_base' => 40,
        'created_by' => stockLotUser('operator.pustu@ruang-obat.test')->id,
    ]);

    Sanctum::actingAs(stockLotUser('operator.pustu@ruang-obat.test'));

    $this->getJson("/api/v1/stock-lots/{$lot->id}")
        ->assertOk()
        ->assertJsonPath('data.lot.batch_no', 'PUSTU-LEDGER')
        ->assertJsonPath('data.ledger.0.doc_type', 'RECEIPT')
        ->assertJsonPath('data.ledger.0.doc_number', 'RCV-TEST-0001');

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson("/api/v1/stock-lots/{$lot->id}")->assertForbidden();
});

it('rejects readers without the stock permission', function () {
    Sanctum::actingAs(stockLotUser('pembuat.po@ruang-obat.test'));

    $this->getJson('/api/v1/stock-lots')->assertForbidden();
    $this->getJson('/api/v1/stock-summary')->assertForbidden();
});

it('aggregates stock per drug with batch count and total quantity', function () {
    stockLotFixture('PKM-01', 100, 'AGG-1', now()->addMonths(6)->toDateString());
    stockLotFixture('PKM-01', 40, 'AGG-2', now()->addMonths(7)->toDateString());
    stockLotFixture('PUSTU-01', 25, 'AGG-3', now()->addMonths(6)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-summary')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.drug.generic_name', 'parasetamol')
        ->assertJsonPath('data.0.batch_count', 2)
        ->assertJsonPath('data.0.total_qty_base', 140);

    Sanctum::actingAs(stockLotUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/stock-summary')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_count', 3)
        ->assertJsonPath('data.0.total_qty_base', 165);
});

it('filters aggregated stock by fund source', function () {
    $dak = FundSource::query()->where('code', 'DAK')->firstOrFail();
    $bok = FundSource::query()->where('code', 'BOK')->firstOrFail();
    $drugId = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');

    stockLotFixture('PKM-01', 100, 'FUND-DAK', now()->addMonths(6)->toDateString());
    StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', 'PKM-01')->value('id'),
        'drug_id' => $drugId,
        'batch_no' => 'FUND-BOK',
        'expired_date' => now()->addMonths(7)->toDateString(),
        'fund_source_id' => $bok->id,
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 50,
        'unit_cost' => 1200,
        'last_movement_at' => now()->subDays(2),
    ]);

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/stock-summary?fund_source_id='.$dak->id)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.batch_count', 1)
        ->assertJsonPath('data.0.total_qty_base', 100);
});

it('returns per-drug stock detail with lots and totals', function () {
    $lot = stockLotFixture('PKM-01', 100, 'DRUG-1', now()->addMonths(6)->toDateString());
    stockLotFixture('PKM-01', 50, 'DRUG-2', now()->addMonths(9)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson("/api/v1/stock-summary/{$lot->drug_id}")
        ->assertOk()
        ->assertJsonPath('data.totals.batch_count', 2)
        ->assertJsonPath('data.totals.total_qty_base', 150)
        ->assertJsonCount(2, 'data.lots')
        ->assertJsonPath('data.lots.0.batch_no', 'DRUG-1');
});

it('hides drugs whose lots belong to other facilities', function () {
    $lot = stockLotFixture('PUSTU-01', 40, 'OTHER-DRUG', now()->addMonths(6)->toDateString());

    Sanctum::actingAs(stockLotUser('operator.pkm@ruang-obat.test'));

    $this->getJson("/api/v1/stock-summary/{$lot->drug_id}")
        ->assertOk()
        ->assertJsonPath('data.totals.batch_count', 0)
        ->assertJsonCount(0, 'data.lots');

    $this->getJson('/api/v1/stock-summary')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
