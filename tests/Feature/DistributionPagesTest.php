<?php

use App\Models\Distribution;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function sbbkPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function sbbkPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function sbbkPageDistribution(string $status = 'in_transit', string $from = 'PKM-01', string $to = 'PUSTU-01'): Distribution
{
    $fundSourceId = (int) FundSource::query()->where('code', 'DAK')->value('id');

    $distribution = Distribution::query()->create([
        'from_facility_id' => sbbkPageFacility($from),
        'to_facility_id' => sbbkPageFacility($to),
        'sbbk_number' => 'SBBK-PAGE-0001',
        'fund_source_id' => $fundSourceId,
        'status' => $status,
        'issued_at' => now(),
        'total_value' => 20000,
    ]);

    $distribution->items()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'batch_no' => 'SBBK-BATCH-01',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => $fundSourceId,
        'qty_issued_base' => 20,
        'unit_cost' => 1000,
    ]);

    return $distribution->refresh();
}

it('renders the sbbk list for distribution roles', function () {
    $this->actingAs(sbbkPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/distribusi')
        ->assertOk()
        ->assertSee('Surat Bukti Barang Keluar')
        ->assertSee('Terbitkan SBBK');

    $this->actingAs(sbbkPageUser('operator.pustu@ruang-obat.test'))
        ->get('/distribusi')
        ->assertForbidden();
});

it('renders the in-transit view with its own heading', function () {
    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi/in-transit')
        ->assertOk()
        ->assertSee('SBBK dalam perjalanan')
        ->assertSee('Transit');
});

it('offers facility, fund source, and issue date filters on both lists', function () {
    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi')
        ->assertOk()
        ->assertSee('from_facility_id')
        ->assertSee('to_facility_id')
        ->assertSee('Semua fasilitas asal')
        ->assertSee('Semua fasilitas tujuan')
        ->assertSee('api/v1/facilities')
        ->assertSee('fund_source_id')
        ->assertSee('api/v1/fund-sources')
        ->assertSee('Semua sumber dana')
        ->assertSee('data-filter-date')
        ->assertSee('z-[80]', false)
        ->assertSee('--dt-filter-panel-width: 34rem', false)
        ->assertSee('Terbit dari')
        ->assertSee('Terbit sampai');

    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi/in-transit')
        ->assertOk()
        ->assertSee('from_facility_id')
        ->assertSee('fund_source_id')
        ->assertSee('data-filter-date');
});

it('lays the sbbk filters out in two column groups inside the drawer', function () {
    $response = $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi')
        ->assertOk();

    $html = $response->getContent();

    expect(substr_count($html, 'data-filter-group'))->toBe(3)
        ->and(substr_count($html, 'data-filter-columns="2"'))->toBe(3);

    // Fasilitas asal & tujuan harus berada pada grup yang sama.
    $fromPosition = strpos($html, 'data-filter-field="from_facility_id"');
    $toPosition = strpos($html, 'data-filter-field="to_facility_id"');
    $secondGroup = strpos($html, 'data-filter-group', strpos($html, 'data-filter-group') + 1);
    $thirdGroup = strpos($html, 'data-filter-group', $secondGroup + 1);

    expect($fromPosition)->toBeGreaterThan($secondGroup)
        ->and($fromPosition)->toBeLessThan($thirdGroup)
        ->and($toPosition)->toBeGreaterThan($secondGroup)
        ->and($toPosition)->toBeLessThan($thirdGroup);
});

it('opens the sbbk form with approved requests to distribute', function () {
    $maker = sbbkPageUser('operator.pustu@ruang-obat.test');

    $request = StockRequest::query()->create([
        'facility_id' => sbbkPageFacility('PUSTU-01'),
        'parent_facility_id' => sbbkPageFacility('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'request_number' => 'REQ-SBBK-PAGE-0001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'approved',
        'created_by' => $maker->id,
    ]);

    $request->items()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'qty_requested_base' => 15,
        'qty_approved_base' => 15,
    ]);

    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi/buat')
        ->assertOk()
        ->assertSee('Terbitkan SBBK')
        ->assertSee('REQ-SBBK-PAGE-0001')
        ->assertSee('FEFO otomatis');

    $this->actingAs(sbbkPageUser('operator.pkm@ruang-obat.test'))
        ->get('/distribusi/buat')
        ->assertForbidden();
});

it('shows the receive action to the destination facility', function () {
    $distribution = sbbkPageDistribution('in_transit', 'DINKES-01', 'PKM-01');

    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi/'.$distribution->id)
        ->assertOk()
        ->assertSee('SBBK-PAGE-0001')
        ->assertSee('Terima barang (BAST)');

    $this->actingAs(sbbkPageUser('apoteker.rs@ruang-obat.test'))
        ->get('/distribusi/'.$distribution->id)
        ->assertForbidden();
});

it('hides the receive action after the bast exists', function () {
    $distribution = sbbkPageDistribution('in_transit', 'DINKES-01', 'PKM-01');

    $distribution->bast()->create([
        'bast_number' => 'BAST-PAGE-0001',
        'received_by' => sbbkPageUser('apoteker.pkm@ruang-obat.test')->id,
        'received_at' => now(),
    ]);

    $this->actingAs(sbbkPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/distribusi/'.$distribution->id)
        ->assertOk()
        ->assertSee('Buka BAST')
        ->assertDontSee('Terima barang (BAST)');
});
