<?php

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

function requestPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function requestPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function requestPageRequest(string $status = 'draft', string $makerEmail = 'operator.pustu@ruang-obat.test'): StockRequest
{
    $maker = requestPageUser($makerEmail);

    $request = StockRequest::query()->create([
        'facility_id' => requestPageFacility('PUSTU-01'),
        'parent_facility_id' => requestPageFacility('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'request_number' => 'REQ-PAGE-0001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => $status,
        'created_by' => $maker->id,
    ]);

    $request->items()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'qty_requested_base' => 12,
        'notes' => 'Kebutuhan bulanan',
    ]);

    return $request;
}

it('renders the request list for roles with read permission', function () {
    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan')
        ->assertOk()
        ->assertSee('Permintaan ke induk')
        ->assertSee('Buat permintaan');

    $this->actingAs(requestPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/permintaan')
        ->assertOk()
        ->assertSee('Daftar permintaan')
        ->assertDontSee('Buat permintaan');

    $this->actingAs(requestPageUser('pembuat.po@ruang-obat.test'))
        ->get('/permintaan')
        ->assertForbidden();
});

it('opens the request form only for roles with create permission', function () {
    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan/buat')
        ->assertOk()
        ->assertSee('Buat permintaan')
        ->assertSee('Item permintaan')
        ->assertSee('DAK');

    $this->actingAs(requestPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/permintaan/buat')
        ->assertForbidden();
});

it('shows draft actions to the maker and hides approval', function () {
    $request = requestPageRequest();

    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan/'.$request->id)
        ->assertOk()
        ->assertSee('Ajukan untuk persetujuan')
        ->assertDontSee('Setujui permintaan')
        ->assertDontSee('Tolak permintaan');
});

it('shows approval to the parent facility and enforces maker-checker separation', function () {
    $request = requestPageRequest('submitted');

    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan/'.$request->id)
        ->assertOk()
        ->assertSee('segregation of duties')
        ->assertDontSee('Setujui permintaan');

    $this->actingAs(requestPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/permintaan/'.$request->id)
        ->assertOk()
        ->assertSee('Setujui permintaan')
        ->assertSee('Tolak permintaan')
        ->assertDontSee('segregation of duties');
});

it('serves the incoming request detail to the warehouse chief', function () {
    $request = requestPageRequest('submitted', 'operator.pkm@ruang-obat.test');
    $request->forceFill([
        'facility_id' => requestPageFacility('PKM-01'),
        'parent_facility_id' => requestPageFacility('DINKES-01'),
    ])->save();

    $this->actingAs(requestPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/permintaan/'.$request->id)
        ->assertOk()
        ->assertSee('REQ-PAGE-0001')
        ->assertSee('Setujui permintaan');
});

it('only allows the maker to edit a draft request', function () {
    $request = requestPageRequest();

    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan/'.$request->id.'/ubah')
        ->assertOk()
        ->assertSee('Ubah REQ-PAGE-0001');

    $this->actingAs(requestPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/permintaan/'.$request->id.'/ubah')
        ->assertForbidden();

    $request->forceFill(['status' => 'submitted'])->save();

    $this->actingAs(requestPageUser('operator.pustu@ruang-obat.test'))
        ->get('/permintaan/'.$request->id.'/ubah')
        ->assertForbidden();
});
