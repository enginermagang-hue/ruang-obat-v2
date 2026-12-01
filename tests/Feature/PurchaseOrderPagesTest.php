<?php

use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function poPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function poPageOrder(string $status = 'submitted', string $creatorEmail = 'pembuat.po@ruang-obat.test'): PurchaseOrder
{
    return PurchaseOrder::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'po_number' => 'PO-PAGE-0001',
        'source_channel' => 'VIA_IFK',
        'status' => $status,
        'total_amount' => 1500000,
        'created_by' => poPageUser($creatorEmail)->id,
    ]);
}

it('renders the purchase order list for procurement roles', function () {
    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get('/purchase-order')
        ->assertOk()
        ->assertSee('Purchase Order')
        ->assertSee('Buat PO');

    $this->actingAs(poPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/purchase-order')
        ->assertOk()
        ->assertDontSee('Buat PO');

    $this->actingAs(poPageUser('operator.pustu@ruang-obat.test'))
        ->get('/purchase-order')
        ->assertForbidden();
});

it('allows creating a PO only for roles with the create permission', function () {
    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get('/purchase-order/buat')
        ->assertOk()
        ->assertSee('Buat purchase order')
        ->assertSee('DINKES-01')
        ->assertDontSee('RS-01')
        ->assertSee('data-hs-select', false)
        ->assertSee('lineItems', false)
        ->assertSee('Tambah item');

    $this->actingAs(poPageUser('penyetuju.po@ruang-obat.test'))
        ->get('/purchase-order/buat')
        ->assertForbidden();

    $this->actingAs(poPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/purchase-order/buat')
        ->assertForbidden();
});

it('shows draft actions to the maker and hides self-approval', function () {
    $order = poPageOrder('draft');

    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}")
        ->assertOk()
        ->assertSee('Detail purchase order')
        ->assertSee('Ajukan untuk persetujuan')
        ->assertSee('Ubah')
        ->assertSee('Hapus draft')
        ->assertDontSee('Setujui PO');

    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}/ubah")
        ->assertOk()
        ->assertSee('Ubah PO-PAGE-0001');
});

it('offers approval to the checker but never to the maker', function () {
    $order = poPageOrder('submitted');

    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}")
        ->assertOk()
        ->assertSee('segregation of duties')
        ->assertDontSee('Setujui PO');

    $this->actingAs(poPageUser('penyetuju.po@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}")
        ->assertOk()
        ->assertSee('Setujui PO')
        ->assertDontSee('Ajukan untuk persetujuan')
        ->assertDontSee('Hapus draft');
});

it('blocks editing a non-draft PO and cross-facility access', function () {
    $order = poPageOrder('approved');

    $this->actingAs(poPageUser('pembuat.po@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}/ubah")
        ->assertForbidden();

    $this->actingAs(poPageUser('kepala.rs@ruang-obat.test'))
        ->get("/purchase-order/{$order->id}")
        ->assertForbidden();
});
