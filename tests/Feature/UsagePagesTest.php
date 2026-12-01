<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLot;
use App\Models\Usage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function usagePageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function usagePageLot(string $facilityCode = 'PUSTU-01', float $qty = 100): StockLot
{
    return StockLot::query()->create([
        'facility_id' => (int) Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => 'USAGE-PAGE-01',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1000,
    ]);
}

function usagePageUsage(StockLot $lot, array $overrides = []): Usage
{
    return Usage::query()->create(array_merge([
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 5,
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
        'created_by' => usagePageUser('operator.pustu@ruang-obat.test')->id,
    ], $overrides));
}

it('renders the usage list for roles with read permission', function () {
    $this->actingAs(usagePageUser('operator.pustu@ruang-obat.test'))
        ->get('/pemakaian')
        ->assertOk()
        ->assertSee('Pemakaian obat')
        ->assertSee('Catat pemakaian');

    $this->actingAs(usagePageUser('petugas.gudang@ruang-obat.test'))
        ->get('/pemakaian')
        ->assertOk()
        ->assertSee('Daftar pemakaian');

    $this->actingAs(usagePageUser('pembuat.po@ruang-obat.test'))
        ->get('/pemakaian')
        ->assertForbidden();
});

it('opens the batch usage form for roles with create permission', function () {
    $this->actingAs(usagePageUser('operator.pustu@ruang-obat.test'))
        ->get('/pemakaian/buat')
        ->assertOk()
        ->assertSee('Catat pemakaian')
        ->assertSee('Item pemakaian')
        ->assertSee('FEFO otomatis');

    $this->actingAs(usagePageUser('penyetuju.po@ruang-obat.test'))
        ->get('/pemakaian/buat')
        ->assertForbidden();
});

it('shows usage detail and limits void to supervisors', function () {
    $lot = usagePageLot();
    $usage = usagePageUsage($lot);

    $this->actingAs(usagePageUser('operator.pustu@ruang-obat.test'))
        ->get('/pemakaian/'.$usage->id)
        ->assertOk()
        ->assertSee('USG-000001')
        ->assertSee('USAGE-PAGE-01')
        ->assertDontSee('runVoid()', false);

    $this->actingAs(usagePageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/pemakaian/'.$usage->id)
        ->assertOk()
        ->assertSee('runVoid()', false);
});

it('marks a voided usage and hides the void action', function () {
    $lot = usagePageLot();
    $usage = usagePageUsage($lot, [
        'voided_at' => now(),
        'voided_by' => usagePageUser('apoteker.pkm@ruang-obat.test')->id,
        'void_reason' => 'Salah input',
    ]);

    $this->actingAs(usagePageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/pemakaian/'.$usage->id)
        ->assertOk()
        ->assertSee('Pemakaian ini sudah dibatalkan')
        ->assertSee('Salah input')
        ->assertDontSee('runVoid()', false);
});
