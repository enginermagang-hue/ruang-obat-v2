<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\LplpoReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function lplpoPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function lplpoPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function lplpoPageReport(string $status = 'draft', string $makerEmail = 'operator.pustu@ruang-obat.test'): LplpoReport
{
    $maker = lplpoPageUser($makerEmail);

    $report = LplpoReport::query()->create([
        'facility_id' => lplpoPageFacility('PUSTU-01'),
        'period_month' => now()->startOfMonth()->toDateString(),
        'period_type' => 'MONTHLY',
        'status' => $status,
        'generated_by' => $maker->id,
    ]);

    $report->lines()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'stock_start_base' => 100,
        'received_base' => 20,
        'provision_base' => 120,
        'usage_base' => 30,
        'stock_end_base' => 90,
        'stock_optimum_base' => 50,
        'requested_base' => 10,
        'granted_base' => $status === 'approved' ? 8 : null,
        'per_fund_json' => [],
    ]);

    return $report->refresh();
}

it('renders the lplpo list for planning roles', function () {
    $this->actingAs(lplpoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/lplpo')
        ->assertOk()
        ->assertSee('Laporan Pemakaian & Permintaan Obat')
        ->assertSee('Buat LPLPO');

    $this->actingAs(lplpoPageUser('admin@ruang-obat.test'))
        ->get('/lplpo')
        ->assertOk()
        ->assertSee('Daftar LPLPO')
        ->assertDontSee('Buat LPLPO');

    $this->actingAs(lplpoPageUser('pembuat.po@ruang-obat.test'))
        ->get('/lplpo')
        ->assertForbidden();
});

it('opens the lplpo form for roles with create permission', function () {
    $this->actingAs(lplpoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/lplpo/buat')
        ->assertOk()
        ->assertSee('Buat LPLPO')
        ->assertSee('Faktor stok optimum')
        ->assertSee('Triwulan');

    $this->actingAs(lplpoPageUser('admin@ruang-obat.test'))
        ->get('/lplpo/buat')
        ->assertForbidden();
});

it('shows submit to the maker and approve with granted inputs to the parent', function () {
    $report = lplpoPageReport('submitted');

    $this->actingAs(lplpoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/lplpo/'.$report->id)
        ->assertOk()
        ->assertSee('segregation of duties')
        ->assertDontSee("ask('approve')", false);

    $this->actingAs(lplpoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/lplpo/'.$report->id)
        ->assertOk()
        ->assertSee("ask('approve')", false)
        ->assertSee('data-granted', false);
});

it('shows granted quantities after approval', function () {
    $report = lplpoPageReport('approved');

    $this->actingAs(lplpoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/lplpo/'.$report->id)
        ->assertOk()
        ->assertSee('Pemberian')
        ->assertSee('LPLPO sudah disetujui');
});
