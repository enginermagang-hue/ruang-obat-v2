<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function opnamePageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function opnamePageLot(string $facilityCode = 'PUSTU-01', float $qty = 100): StockLot
{
    return StockLot::query()->create([
        'facility_id' => (int) Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => 'OPNAME-PAGE-01',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1000,
    ]);
}

function opnamePageOpname(StockLot $lot, string $status = 'draft', string $makerEmail = 'operator.pustu@ruang-obat.test'): StockOpname
{
    $maker = opnamePageUser($makerEmail);

    $opname = StockOpname::query()->create([
        'facility_id' => $lot->facility_id,
        'period' => now()->startOfMonth()->toDateString(),
        'status' => $status,
        'reason_required' => true,
        'created_by' => $maker->id,
    ]);

    $opname->lines()->create([
        'stock_lot_id' => $lot->id,
        'system_qty_base' => 100,
        'physical_qty_base' => 95,
        'diff_base' => -5,
        'reason' => 'Susut timbang',
    ]);

    return $opname->refresh();
}

it('renders the opname list for monitoring and operational roles', function () {
    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname')
        ->assertOk()
        ->assertSee('Stock opname')
        ->assertSee('Buat opname');

    $this->actingAs(opnamePageUser('admin@ruang-obat.test'))
        ->get('/opname')
        ->assertOk()
        ->assertSee('Daftar opname')
        ->assertDontSee('Buat opname');

    $this->actingAs(opnamePageUser('pembuat.po@ruang-obat.test'))
        ->get('/opname')
        ->assertForbidden();
});

it('opens the opname form only for roles with create permission', function () {
    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/buat')
        ->assertOk()
        ->assertSee('Baris hitung fisik')
        ->assertSee('Selisih');

    $this->actingAs(opnamePageUser('petugas.gudang@ruang-obat.test'))
        ->get('/opname/buat')
        ->assertOk();

    $this->actingAs(opnamePageUser('admin@ruang-obat.test'))
        ->get('/opname/buat')
        ->assertForbidden();
});

it('shows draft actions to the maker only', function () {
    $lot = opnamePageLot();
    $opname = opnamePageOpname($lot);

    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/'.$opname->id)
        ->assertOk()
        ->assertSee('Ajukan opname')
        ->assertSee('Hapus draft')
        ->assertDontSee("ask('approve')", false);

    $this->actingAs(opnamePageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/opname/'.$opname->id)
        ->assertOk()
        ->assertDontSee("ask('submit')", false)
        ->assertDontSee("ask('approve')", false);
});

it('lets the parent facility approve a pending opname and enforces sod', function () {
    $lot = opnamePageLot();
    $opname = opnamePageOpname($lot, 'pending');

    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/'.$opname->id)
        ->assertOk()
        ->assertSee('segregation of duties')
        ->assertDontSee("ask('approve')", false);

    $this->actingAs(opnamePageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/opname/'.$opname->id)
        ->assertOk()
        ->assertSee("ask('approve')", false)
        ->assertSee('Tolak opname')
        ->assertSee('Susut timbang');
});

it('allows the maker to edit a draft and blocks edits after submit', function () {
    $lot = opnamePageLot();
    $opname = opnamePageOpname($lot);

    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/'.$opname->id.'/ubah')
        ->assertOk()
        ->assertSee('Ubah opname #'.$opname->id);

    $this->actingAs(opnamePageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/opname/'.$opname->id.'/ubah')
        ->assertForbidden();

    $opname->forceFill(['status' => 'pending'])->save();

    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/'.$opname->id.'/ubah')
        ->assertForbidden();
});

it('shows the approved note after the opname is approved', function () {
    $lot = opnamePageLot();
    $opname = opnamePageOpname($lot, 'approved');
    $opname->forceFill([
        'approved_by' => opnamePageUser('apoteker.pkm@ruang-obat.test')->id,
        'approved_at' => now(),
    ])->save();

    $this->actingAs(opnamePageUser('operator.pustu@ruang-obat.test'))
        ->get('/opname/'.$opname->id)
        ->assertOk()
        ->assertSee('Opname disetujui')
        ->assertDontSee('Hapus draft');
});
