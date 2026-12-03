<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\Receipt;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function receiptPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function receiptPageReceipt(string $status = 'draft', string $creatorEmail = 'petugas.gudang@ruang-obat.test'): Receipt
{
    $facilityId = (int) Facility::query()->where('code', 'DINKES-01')->value('id');
    $creator = receiptPageUser($creatorEmail);
    $drug = Drug::query()->firstOrFail();

    $receipt = Receipt::query()->create([
        'facility_id' => $facilityId,
        'receipt_number' => 'RECEIPT-PAGE-0001',
        'supplier_id' => Supplier::query()->value('id'),
        'received_at' => now()->toDateString(),
        'status' => $status,
        'total_amount' => 240000,
        'created_by' => $creator->id,
    ]);

    $receipt->items()->create([
        'drug_id' => $drug->id,
        'batch_no' => 'BATCH-PAGE-01',
        'expired_date' => now()->addYear()->endOfMonth()->toDateString(),
        'qty_pack' => 2,
        'qty_base' => 200,
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'unit_price' => 1200,
        'subtotal' => 240000,
        'condition' => 'good',
    ]);

    return $receipt;
}

it('renders the receipt list for warehouse roles only', function () {
    $this->actingAs(receiptPageUser('petugas.gudang@ruang-obat.test'))
        ->get('/penerimaan')
        ->assertOk()
        ->assertSee('Penerimaan gudang')
        ->assertSee('Buat penerimaan');

    $this->actingAs(receiptPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/penerimaan')
        ->assertOk()
        ->assertSee('Daftar penerimaan');

    $this->actingAs(receiptPageUser('penyetuju.po@ruang-obat.test'))
        ->get('/penerimaan')
        ->assertOk()
        ->assertDontSee('Buat penerimaan');

    $this->actingAs(receiptPageUser('operator.pustu@ruang-obat.test'))
        ->get('/penerimaan')
        ->assertForbidden();
});

it('opens the receipt form only for roles with the create permission', function () {
    $this->actingAs(receiptPageUser('petugas.gudang@ruang-obat.test'))
        ->get('/penerimaan/buat')
        ->assertOk()
        ->assertSee('Buat penerimaan')
        ->assertSee('DINKES-01')
        ->assertDontSee('RS-01')
        ->assertSee('lineItems', false)
        ->assertSee('type="month"', false)
        ->assertSee('Tambah item');

    $this->actingAs(receiptPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/penerimaan/buat')
        ->assertOk();

    $this->actingAs(receiptPageUser('operator.pustu@ruang-obat.test'))
        ->get('/penerimaan/buat')
        ->assertForbidden();

    $this->actingAs(receiptPageUser('pembuat.po@ruang-obat.test'))
        ->get('/penerimaan/buat')
        ->assertForbidden();
});

it('offers verification to the checker but never to the maker', function () {
    $receipt = receiptPageReceipt('draft');

    $this->actingAs(receiptPageUser('petugas.gudang@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertOk()
        ->assertSee('Detail penerimaan')
        ->assertSee('segregation of duties')
        ->assertSee('Hapus draft')
        ->assertDontSee('Verifikasi &amp; posting', false);

    $this->actingAs(receiptPageUser('kepala.gudang@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertOk()
        ->assertSee('Verifikasi &amp; posting', false)
        ->assertDontSee('Hapus draft')
        ->assertDontSee('segregation of duties');
});

it('hides the verification action once the receipt is posted', function () {
    $receipt = receiptPageReceipt('posted');

    // Verifikator (bukan pembuat) kini bisa membatalkan penerimaan yang sudah diposting.
    $this->actingAs(receiptPageUser('kepala.gudang@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertOk()
        ->assertSee('Batalkan penerimaan')
        ->assertDontSee('Verifikasi &amp; posting', false)
        ->assertDontSee('Hapus draft');

    // Pembuat tidak bisa mem-void penerimaannya sendiri; catatan status tampil.
    $this->actingAs(receiptPageUser('petugas.gudang@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertOk()
        ->assertSee('sudah diposting')
        ->assertDontSee('Batalkan penerimaan')
        ->assertDontSee('Verifikasi &amp; posting', false);
});

it('blocks cross-facility access to a receipt', function () {
    $receipt = receiptPageReceipt();

    $this->actingAs(receiptPageUser('petugas.penerimaan.rs@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertForbidden();

    $this->actingAs(receiptPageUser('operator.pustu@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertForbidden();
});

it('shows the quarantine note for damaged items', function () {
    $receipt = receiptPageReceipt('posted');

    $receipt->items()->update(['condition' => 'damaged']);

    $this->actingAs(receiptPageUser('kepala.gudang@ruang-obat.test'))
        ->get("/penerimaan/{$receipt->id}")
        ->assertOk()
        ->assertSee('masuk karantina');
});
