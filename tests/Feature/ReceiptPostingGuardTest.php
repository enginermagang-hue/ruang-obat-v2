<?php

use App\Models\Drug;
use App\Models\DrugPackaging;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\QuarantineLot;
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

function guardUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

/**
 * @return array<string, mixed>
 */
function guardPoPayload(): array
{
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->firstOrFail();
    $packaging = DrugPackaging::query()->where('drug_id', $drug->id)->where('unit_name', 'Box')->firstOrFail();

    return [
        'facility_id' => (int) Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => (int) FundSource::query()->where('code', 'APBD_I')->value('id'),
        'supplier_id' => (int) Supplier::query()->value('id'),
        'items' => [[
            'drug_id' => $drug->id,
            'packaging_id' => $packaging->id,
            'qty_pack' => 2,
            'unit_price' => 120000,
        ]],
    ];
}

/**
 * @return array<string, mixed>
 */
function guardApprovedOrder(): array
{
    Sanctum::actingAs(guardUser('pembuat.po@ruang-obat.test'));

    $order = test()->postJson('/api/v1/purchase-orders', guardPoPayload())->json('data');

    Sanctum::actingAs(guardUser('penyetuju.po@ruang-obat.test'));

    test()->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertOk();

    return $order;
}

/**
 * @param  array<string, mixed>  $order
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function guardReceiptPayload(array $order, array $overrides = []): array
{
    $poItem = $order['items'][0];

    return [
        'purchase_order_id' => $order['id'],
        'facility_id' => $order['facility_id'],
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'items' => [[
            'po_item_id' => $poItem['id'],
            'drug_id' => $poItem['drug_id'],
            'batch_no' => 'BATCH-GUARD-01',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 2,
            'qty_base' => 200,
            'fund_source_id' => $order['fund_source_id'],
            'unit_price' => 1200,
        ]],
    ] + $overrides;
}

it('rejects a receipt that exceeds the remaining purchase order quantity', function () {
    $order = guardApprovedOrder();

    Sanctum::actingAs(guardUser('petugas.gudang@ruang-obat.test'));

    $payload = guardReceiptPayload($order);
    $payload['items'][0]['qty_base'] = 300;

    $this->postJson('/api/v1/receipts', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('items.0.qty_base');

    expect(Receipt::query()->count())->toBe(0)
        ->and(StockLot::query()->where('batch_no', 'BATCH-GUARD-01')->exists())->toBeFalse();
});

it('enforces the remaining quantity at posting under the row lock', function () {
    $order = guardApprovedOrder();
    $poItem = $order['items'][0];

    Sanctum::actingAs(guardUser('petugas.gudang@ruang-obat.test'));

    $this->postJson('/api/v1/receipts', guardReceiptPayload($order))->assertCreated();

    Sanctum::actingAs(guardUser('kepala.gudang@ruang-obat.test'));

    $first = Receipt::query()->latest('id')->firstOrFail();
    $this->postJson("/api/v1/receipts/{$first->id}/verify")->assertOk();

    // Baris kedua dibuat langsung (melewati validasi request) untuk menguji guard posting.
    $second = Receipt::query()->create([
        'facility_id' => $order['facility_id'],
        'purchase_order_id' => $order['id'],
        'receipt_number' => 'RECEIPT-GUARD-0002',
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'status' => 'draft',
        'total_amount' => 100,
        'created_by' => guardUser('petugas.gudang@ruang-obat.test')->id,
    ]);

    $second->items()->create([
        'po_item_id' => $poItem['id'],
        'drug_id' => $poItem['drug_id'],
        'batch_no' => 'BATCH-GUARD-02',
        'expired_date' => now()->addYear()->endOfMonth()->toDateString(),
        'qty_pack' => 1,
        'qty_base' => 1,
        'fund_source_id' => $order['fund_source_id'],
        'unit_price' => 100,
        'subtotal' => 100,
        'condition' => 'good',
    ]);

    $this->postJson("/api/v1/receipts/{$second->id}/verify")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'melebihi sisa PO'));

    expect($second->refresh()->status)->toBe('draft')
        ->and(StockLot::query()->where('batch_no', 'BATCH-GUARD-02')->exists())->toBeFalse();
});

it('rejects a purchase order item that belongs to another order', function () {
    $order = guardApprovedOrder();
    $otherOrder = guardApprovedOrder();

    Sanctum::actingAs(guardUser('petugas.gudang@ruang-obat.test'));

    $payload = guardReceiptPayload($order);
    $payload['items'][0]['po_item_id'] = $otherOrder['items'][0]['id'];

    $this->postJson('/api/v1/receipts', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('items.0.po_item_id');
});

it('posts damaged items into quarantine instead of available stock', function () {
    $order = guardApprovedOrder();

    Sanctum::actingAs(guardUser('petugas.gudang@ruang-obat.test'));

    $payload = guardReceiptPayload($order);
    $payload['items'][0]['condition'] = 'damaged';
    $payload['items'][0]['qty_base'] = 100;

    $receiptId = $this->postJson('/api/v1/receipts', $payload)->assertCreated()->json('data.id');

    Sanctum::actingAs(guardUser('kepala.gudang@ruang-obat.test'));

    $this->postJson("/api/v1/receipts/{$receiptId}/verify")
        ->assertOk()
        ->assertJsonPath('data.status', 'posted');

    $quarantined = StockLot::query()->where('batch_no', 'BATCH-GUARD-01')->where('state', 'QUARANTINE')->first();

    expect($quarantined)->not->toBeNull()
        ->and((float) $quarantined->qty_on_hand_base)->toBe(100.0)
        ->and(StockLot::query()->where('batch_no', 'BATCH-GUARD-01')->where('state', 'AVAILABLE')->exists())->toBeFalse();

    $this->assertDatabaseHas('quarantine_lots', [
        'stock_lot_id' => $quarantined->id,
        'reason' => 'damaged',
    ]);

    $label = QuarantineLot::query()->where('stock_lot_id', $quarantined->id)->value('label_code');

    expect($label)->toStartWith('QRN-');

    $ledger = StockLedger::query()->where('stock_lot_id', $quarantined->id)->firstOrFail();

    expect((float) $ledger->balance_after_base)->toBe(100.0)
        ->and($ledger->doc_type)->toBe('RECEIPT');
});
