<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\Rko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function rkoPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function rkoPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function rkoPageRko(string $status = 'draft', string $makerEmail = 'apoteker.pkm@ruang-obat.test', ?int $year = null): Rko
{
    $maker = rkoPageUser($makerEmail);

    $rko = Rko::query()->create([
        'facility_id' => rkoPageFacility('PKM-01'),
        'year' => $year ?? (int) now()->year,
        'source_channel' => 'VIA_IFK',
        'status' => $status,
        'created_by' => $maker->id,
        'rejection_note' => $status === 'rejected' ? 'Buffer terlalu tinggi' : null,
    ]);

    $rko->lines()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'avg_usage_12m' => 10,
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'stock_end_base' => 5,
        'need_base' => 20,
    ]);

    return $rko->refresh();
}

it('renders the rko list for non-pustu roles', function () {
    $this->actingAs(rkoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/rko')
        ->assertOk()
        ->assertSee('Rencana Kebutuhan Obat')
        ->assertSee('Susun RKO');

    $this->actingAs(rkoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/rko')
        ->assertForbidden();
});

it('opens the rko form with automatic and manual modes', function () {
    $this->actingAs(rkoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/rko/buat')
        ->assertOk()
        ->assertSee('Sumber baris')
        ->assertSee('Baris manual');

    $this->actingAs(rkoPageUser('operator.pustu@ruang-obat.test'))
        ->get('/rko/buat')
        ->assertForbidden();
});

it('shows submit, verify, and send actions per status', function () {
    $draft = rkoPageRko('draft');

    $this->actingAs(rkoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/rko/'.$draft->id)
        ->assertOk()
        ->assertSee('Ajukan RKO')
        ->assertDontSee("ask('verify')", false);

    $submitted = rkoPageRko('submitted', 'apoteker.pkm@ruang-obat.test', (int) now()->year - 1);

    $this->actingAs(rkoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/rko/'.$submitted->id)
        ->assertOk()
        ->assertSee('segregation of duties')
        ->assertDontSee("ask('verify')", false);

    $this->actingAs(rkoPageUser('admin@ruang-obat.test'))
        ->get('/rko/'.$submitted->id)
        ->assertOk()
        ->assertSee("ask('verify')", false)
        ->assertSee('Tolak RKO');

    $verified = rkoPageRko('verified', 'apoteker.pkm@ruang-obat.test', (int) now()->year - 2);

    $this->actingAs(rkoPageUser('admin@ruang-obat.test'))
        ->get('/rko/'.$verified->id)
        ->assertOk()
        ->assertSee("ask('send')", false);
});

it('shows the rejection note', function () {
    $rejected = rkoPageRko('rejected');

    $this->actingAs(rkoPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/rko/'.$rejected->id)
        ->assertOk()
        ->assertSee('Buffer terlalu tinggi')
        ->assertSee('Perbaiki masukan');
});
