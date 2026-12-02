<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function stockPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function stockPageLot(string $facilityCode, string $batch): StockLot
{
    return StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => now()->addMonths(5)->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 75,
        'unit_cost' => 800,
    ]);
}

it('renders the stock page with the server data table', function () {
    stockPageLot('PKM-01', 'PAGE-LOT-01');

    $this->actingAs(stockPageUser('operator.pkm@ruang-obat.test'))
        ->get('/stok')
        ->assertOk()
        ->assertSee('Stok & Batch')
        ->assertSee('Saldo per obat')
        ->assertSee('stock-summary')
        ->assertSee('Near-ED (< 6 bulan)');
});

it('shows the facility filter and drug name column for dinas users', function () {
    $this->actingAs(stockPageUser('admin@ruang-obat.test'))
        ->get('/stok')
        ->assertOk()
        ->assertSee('Nama Obat')
        ->assertSee('Semua fasilitas')
        ->assertSee('facility_id')
        ->assertSee('drug.brand_name')
        ->assertSee('api/v1/facilities')
        ->assertSee('apiSearchQueryKey')
        ->assertSee('Filter')
        ->assertSee('Reset filter')
        ->assertSee('Tutup');
});

it('keeps the facility filter away from non-dinas facility users', function () {
    foreach ([
        'kepala.gudang@ruang-obat.test',
        'operator.pkm@ruang-obat.test',
        'operator.pustu@ruang-obat.test',
    ] as $email) {
        $this->actingAs(stockPageUser($email))
            ->get('/stok')
            ->assertOk()
            ->assertSee('data-hs-select', false)
            ->assertDontSee('Semua fasilitas')
            ->assertDontSee('facility_id')
            ->assertDontSee('api/v1/facilities')
            ->assertDontSee('Reset filter');
    }
});

it('renders the lot detail page and blocks other facilities', function () {
    $own = stockPageLot('PKM-01', 'PAGE-OWN');
    $other = stockPageLot('PUSTU-01', 'PAGE-OTHER');

    $this->actingAs(stockPageUser('operator.pkm@ruang-obat.test'))
        ->get("/stok/{$own->id}")
        ->assertOk()
        ->assertSee('Riwayat batch')
        ->assertSee('Mutasi ledger (50 terakhir)');

    $this->actingAs(stockPageUser('operator.pkm@ruang-obat.test'))
        ->get("/stok/{$other->id}")
        ->assertForbidden();
});

it('renders the per-drug stock detail page', function () {
    $lot = stockPageLot('PKM-01', 'PAGE-DRUG');

    $this->actingAs(stockPageUser('operator.pkm@ruang-obat.test'))
        ->get("/stok/obat/{$lot->drug_id}")
        ->assertOk()
        ->assertSee('Detail stok obat')
        ->assertSee('stockDrugDetail')
        ->assertSee('Cari batch atau fasilitas…')
        ->assertSee('Baris per halaman')
        ->assertDontSee('stock-drug-facility');

    $this->actingAs(stockPageUser('admin@ruang-obat.test'))
        ->get("/stok/obat/{$lot->drug_id}")
        ->assertOk()
        ->assertSee('stock-drug-facility')
        ->assertSee('Semua fasilitas');
});

it('renders pagu and charts on the dinas dashboard', function () {
    $this->actingAs(stockPageUser('admin@ruang-obat.test'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Sebaran kedaluwarsa lot')
        ->assertSee('Pagu anggaran')
        ->assertSee('Menunggu tindakan Anda')
        ->assertSee('Prioritas near-ED');
});

it('keeps the pustu dashboard free of charts and pagu', function () {
    $this->actingAs(stockPageUser('operator.pustu@ruang-obat.test'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Prioritas near-ED')
        ->assertDontSee('Sebaran kedaluwarsa lot')
        ->assertDontSee('Pagu anggaran');
});

it('requires authentication for stock pages', function () {
    $this->get('/stok')->assertRedirect('/login');
    $this->get('/dashboard')->assertRedirect('/login');
});
