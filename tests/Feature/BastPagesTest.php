<?php

use App\Models\Bast;
use App\Models\Distribution;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function bastPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function bastPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function bastPageDistribution(): Distribution
{
    $fundSourceId = (int) FundSource::query()->where('code', 'DAK')->value('id');

    $distribution = Distribution::query()->create([
        'from_facility_id' => bastPageFacility('PKM-01'),
        'to_facility_id' => bastPageFacility('PUSTU-01'),
        'sbbk_number' => 'SBBK-BAST-PAGE-0001',
        'fund_source_id' => $fundSourceId,
        'status' => 'in_transit',
        'issued_at' => now(),
        'total_value' => 20000,
    ]);

    $distribution->items()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'batch_no' => 'BAST-BATCH-01',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => $fundSourceId,
        'qty_issued_base' => 20,
        'unit_cost' => 1000,
    ]);

    return $distribution->refresh();
}

it('renders the bast list for receiving and monitoring roles', function () {
    $this->actingAs(bastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/bast')
        ->assertOk()
        ->assertSee('Berita Acara Serah Terima')
        ->assertSee('Buat BAST');

    $this->actingAs(bastPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/bast')
        ->assertOk()
        ->assertSee('Daftar BAST');

    $this->actingAs(bastPageUser('operator.pkm@ruang-obat.test'))
        ->get('/bast')
        ->assertForbidden();
});

it('opens the receive form for an in-transit sbbk of the destination facility', function () {
    $distribution = bastPageDistribution();

    $this->actingAs(bastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/bast/buat')
        ->assertOk()
        ->assertSee('Pilih SBBK');

    $this->actingAs(bastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/bast/buat?distribution='.$distribution->id)
        ->assertOk()
        ->assertSee('SBBK-BAST-PAGE-0001')
        ->assertSee('Simpan BAST')
        ->assertSee('Dokumen BAST bertanda tangan');
});

it('blocks receiving for another facility or a completed bast', function () {
    $distribution = bastPageDistribution();

    $this->actingAs(bastPageUser('apoteker.rs@ruang-obat.test'))
        ->get('/bast/buat?distribution='.$distribution->id)
        ->assertForbidden();

    $distribution->bast()->create([
        'bast_number' => 'BAST-BAST-PAGE-0001',
        'received_by' => bastPageUser('operator.pustu@ruang-obat.test')->id,
        'received_at' => now(),
    ]);

    $this->actingAs(bastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/bast/buat?distribution='.$distribution->id)
        ->assertStatus(422);
});

it('shows received quantities and discrepancies on the bast detail', function () {
    $distribution = bastPageDistribution();
    $distribution->items()->firstOrFail()->forceFill(['qty_received_base' => 15])->save();

    $bast = Bast::query()->create([
        'distribution_id' => $distribution->id,
        'bast_number' => 'BAST-BAST-PAGE-0001',
        'received_by' => bastPageUser('operator.pustu@ruang-obat.test')->id,
        'received_at' => now(),
        'signed_file_path' => 'attachments/bast/signed.pdf',
        'notes' => 'Dua strip rusak.',
    ]);

    $bast->discrepancies()->create([
        'distribution_item_id' => $distribution->items()->firstOrFail()->id,
        'qty_short_base' => 5,
        'reason' => 'damaged',
        'notes' => 'Kemasan pecah',
    ]);

    $this->actingAs(bastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/bast/'.$bast->id)
        ->assertOk()
        ->assertSee('BAST-BAST-PAGE-0001')
        ->assertSee('Berita acara selisih')
        ->assertSee('Rusak')
        ->assertSee('Unduh dokumen')
        ->assertSee('Dua strip rusak.');
});
