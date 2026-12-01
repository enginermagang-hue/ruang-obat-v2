<?php

use App\Models\Budget;
use App\Models\Drug;
use App\Models\DrugPackaging;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function procurementUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function dinkesId(): int
{
    return (int) Facility::query()->where('code', 'DINKES-01')->value('id');
}

/**
 * @return array<string, mixed>
 */
function poPayload(string $fundSourceCode = 'APBD_I'): array
{
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->firstOrFail();
    $packaging = DrugPackaging::query()->where('drug_id', $drug->id)->where('unit_name', 'Box')->firstOrFail();

    return [
        'facility_id' => dinkesId(),
        'fund_source_id' => FundSource::query()->where('code', $fundSourceCode)->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'notes' => 'PO uji',
        'items' => [[
            'drug_id' => $drug->id,
            'packaging_id' => $packaging->id,
            'qty_pack' => 2,
            'unit_price' => 120000,
        ]],
    ];
}

it('creates and numbers a purchase order', function () {
    Sanctum::actingAs(procurementUser('pembuat.po@ruang-obat.test'));

    $response = $this->postJson('/api/v1/purchase-orders', poPayload())->assertCreated();

    $number = $response->json('data.po_number');

    expect($number)->toMatch('/^PO-[A-Z0-9]+-\d{4}\/\d{4}$/')
        ->and($response->json('data.source_channel'))->toBe('VIA_IFK')
        ->and((float) $response->json('data.total_amount'))->toBe(240000.0)
        ->and((float) $response->json('data.items.0.qty_base'))->toBe(200.0);

    $this->assertDatabaseHas('audit_logs', ['event' => 'po.created']);
});

it('rejects channel mismatch against facility type', function () {
    // Apoteker PKM (BLUD/non-BLUD) boleh membuat PO mandiri, tetapi tidak boleh PO VIA_IFK.
    Sanctum::actingAs(procurementUser('apoteker.pkm@ruang-obat.test'));

    $payload = poPayload();
    $payload['facility_id'] = Facility::query()->where('code', 'PKM-01')->value('id');

    $this->postJson('/api/v1/purchase-orders', $payload)
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'VIA_IFK'));

    // Sumber mandiri hanya untuk fasilitas BLUD.
    $selfManaged = poPayload('BLUD_PKM');
    $selfManaged['facility_id'] = Facility::query()->where('code', 'PKM-01')->value('id');

    $this->postJson('/api/v1/purchase-orders', $selfManaged)
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'BLUD'));
});

it('enforces separation of duties and commits budget on approval', function () {
    $pembuat = procurementUser('pembuat.po@ruang-obat.test');
    $penyetuju = procurementUser('penyetuju.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $orderId = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data.id');

    $this->postJson("/api/v1/purchase-orders/{$orderId}/submit")->assertOk()->assertJsonPath('data.status', 'submitted');

    // Pembuat tidak punya izin approve.
    $this->postJson("/api/v1/purchase-orders/{$orderId}/approve")->assertForbidden();

    Sanctum::actingAs($penyetuju);

    $this->postJson("/api/v1/purchase-orders/{$orderId}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $budget = Budget::query()
        ->where('facility_id', dinkesId())
        ->where('fund_source_id', FundSource::query()->where('code', 'APBD_I')->value('id'))
        ->firstOrFail();

    expect((float) $budget->committed)->toBe(240000.0);
});

it('rejects approval beyond available budget', function () {
    Sanctum::actingAs(procurementUser('pembuat.po@ruang-obat.test'));

    $payload = poPayload();
    $payload['items'][0]['qty_pack'] = 8000; // 8000 x 120.000 jauh melebihi pagu 750 juta

    $orderId = $this->postJson('/api/v1/purchase-orders', $payload)->json('data.id');

    Sanctum::actingAs(procurementUser('penyetuju.po@ruang-obat.test'));

    $this->postJson("/api/v1/purchase-orders/{$orderId}/approve")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Pagu'));
});

it('posts a receipt and moves stock with ledger', function () {
    $pembuat = procurementUser('pembuat.po@ruang-obat.test');
    $penyetuju = procurementUser('penyetuju.po@ruang-obat.test');
    $petugas = procurementUser('petugas.gudang@ruang-obat.test');
    $kepala = procurementUser('kepala.gudang@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $order = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data');

    Sanctum::actingAs($penyetuju);
    $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertOk();

    Sanctum::actingAs($petugas);
    $poItem = $order['items'][0];

    $receiptResponse = $this->postJson('/api/v1/receipts', [
        'purchase_order_id' => $order['id'],
        'facility_id' => $order['facility_id'],
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'items' => [[
            'po_item_id' => $poItem['id'],
            'drug_id' => $poItem['drug_id'],
            'batch_no' => 'BATCH-PO-01',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 2,
            'qty_base' => 200,
            'fund_source_id' => $order['fund_source_id'],
            'unit_price' => 1200,
        ]],
    ])->assertCreated();

    $receiptId = $receiptResponse->json('data.id');

    expect($receiptResponse->json('data.status'))->toBe('draft');

    // Input dan verifikator harus berbeda (BR-05).
    $this->postJson("/api/v1/receipts/{$receiptId}/verify")->assertForbidden();

    Sanctum::actingAs($kepala);

    $this->postJson("/api/v1/receipts/{$receiptId}/verify")
        ->assertOk()
        ->assertJsonPath('data.status', 'posted');

    $lot = StockLot::query()->where('facility_id', dinkesId())->where('batch_no', 'BATCH-PO-01')->firstOrFail();

    expect((float) $lot->qty_on_hand_base)->toBe(200.0)
        ->and($lot->expired_date->isEndOfMonth())->toBeTrue();

    $ledger = StockLedger::query()->where('doc_number', $receiptResponse->json('data.receipt_number'))->firstOrFail();

    expect((float) $ledger->qty_in_base)->toBe(200.0)
        ->and((float) $ledger->balance_after_base)->toBe(200.0)
        ->and($ledger->doc_type)->toBe('RECEIPT');

    expect(PurchaseOrder::query()->find($order['id'])->status)->toBe('closed');
    $this->assertDatabaseHas('audit_logs', ['event' => 'receipt.posted']);
});

it('rejects expired batches at posting', function () {
    $pembuat = procurementUser('pembuat.po@ruang-obat.test');
    $penyetuju = procurementUser('penyetuju.po@ruang-obat.test');
    $petugas = procurementUser('petugas.gudang@ruang-obat.test');
    $kepala = procurementUser('kepala.gudang@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $order = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data');

    Sanctum::actingAs($penyetuju);
    $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertOk();

    Sanctum::actingAs($petugas);
    $receiptId = $this->postJson('/api/v1/receipts', [
        'purchase_order_id' => $order['id'],
        'facility_id' => $order['facility_id'],
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'items' => [[
            'po_item_id' => $order['items'][0]['id'],
            'drug_id' => $order['items'][0]['drug_id'],
            'batch_no' => 'BATCH-EXPIRED',
            'expired_date' => now()->subMonth()->startOfMonth()->toDateString(),
            'qty_pack' => 1,
            'qty_base' => 100,
            'fund_source_id' => $order['fund_source_id'],
            'unit_price' => 1000,
        ]],
    ])->json('data.id');

    Sanctum::actingAs($kepala);

    $this->postJson("/api/v1/receipts/{$receiptId}/verify")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'kedaluwarsa'));

    expect(StockLot::query()->where('batch_no', 'BATCH-EXPIRED')->exists())->toBeFalse();
});

it('deletes only draft purchase orders owned by the maker', function () {
    $pembuat = procurementUser('pembuat.po@ruang-obat.test');
    $penyetuju = procurementUser('penyetuju.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $orderId = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data.id');

    $this->deleteJson("/api/v1/purchase-orders/{$orderId}")->assertOk();

    expect(PurchaseOrder::query()->find($orderId))->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['event' => 'po.deleted']);

    // Pembuat lain tidak boleh menghapus draft milik orang lain.
    $secondId = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data.id');

    Sanctum::actingAs($penyetuju);
    $this->deleteJson("/api/v1/purchase-orders/{$secondId}")->assertForbidden();

    // PO non-draft tidak bisa dihapus.
    Sanctum::actingAs($pembuat);
    $this->postJson("/api/v1/purchase-orders/{$secondId}/submit")->assertOk();

    $this->deleteJson("/api/v1/purchase-orders/{$secondId}")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'non-draft'));
});

it('refuses to delete a purchase order that already has receipts', function () {
    $pembuat = procurementUser('pembuat.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $order = $this->postJson('/api/v1/purchase-orders', poPayload())->json('data');

    Receipt::query()->create([
        'facility_id' => $order['facility_id'],
        'purchase_order_id' => $order['id'],
        'receipt_number' => 'RC-DEL-GUARD-01',
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'status' => 'draft',
        'total_amount' => 1000,
        'created_by' => $pembuat->id,
    ]);

    $this->deleteJson("/api/v1/purchase-orders/{$order['id']}")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'penerimaan'));
});

it('deletes only draft receipts owned by the maker', function () {
    $petugas = procurementUser('petugas.gudang@ruang-obat.test');
    $kepala = procurementUser('kepala.gudang@ruang-obat.test');

    Sanctum::actingAs($petugas);
    $receiptId = $this->postJson('/api/v1/receipts', [
        'facility_id' => dinkesId(),
        'supplier_id' => Supplier::query()->value('id'),
        'received_at' => now()->toDateString(),
        'items' => [[
            'drug_id' => Drug::query()->value('id'),
            'batch_no' => 'BATCH-DEL-01',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 1,
            'qty_base' => 100,
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'unit_price' => 1000,
        ]],
    ])->json('data.id');

    $this->deleteJson("/api/v1/receipts/{$receiptId}")->assertOk();

    expect(Receipt::query()->find($receiptId))->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['event' => 'receipt.deleted']);

    // Verifikator bukan pembuat: tidak boleh menghapus.
    $secondId = $this->postJson('/api/v1/receipts', [
        'facility_id' => dinkesId(),
        'supplier_id' => Supplier::query()->value('id'),
        'received_at' => now()->toDateString(),
        'items' => [[
            'drug_id' => Drug::query()->value('id'),
            'batch_no' => 'BATCH-DEL-02',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 1,
            'qty_base' => 100,
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'unit_price' => 1000,
        ]],
    ])->json('data.id');

    Sanctum::actingAs($kepala);
    $this->deleteJson("/api/v1/receipts/{$secondId}")->assertForbidden();

    $this->postJson("/api/v1/receipts/{$secondId}/verify")->assertOk();

    Sanctum::actingAs($petugas);
    $this->deleteJson("/api/v1/receipts/{$secondId}")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'diposting'));
});
