<?php

use App\Models\Budget;
use App\Models\Drug;
use App\Models\DrugPackaging;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function wave2User(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function wave2DinkesId(): int
{
    return (int) Facility::query()->where('code', 'DINKES-01')->value('id');
}

/**
 * @return array<string, mixed>
 */
function wave2PoPayload(): array
{
    $drug = Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->firstOrFail();
    $packaging = DrugPackaging::query()->where('drug_id', $drug->id)->where('unit_name', 'Box')->firstOrFail();

    return [
        'facility_id' => wave2DinkesId(),
        'fund_source_id' => FundSource::query()->where('code', 'APBD_I')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'items' => [[
            'drug_id' => $drug->id,
            'packaging_id' => $packaging->id,
            'qty_pack' => 2,
            'unit_price' => 120000,
        ]],
    ];
}

/**
 * Buat PO approved dan posting penerimaan penuh, kembalikan [order, receipt, lot].
 *
 * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: StockLot}
 */
function wave2PostedReceipt(TestCase $test): array
{
    Sanctum::actingAs(wave2User('pembuat.po@ruang-obat.test'));
    $order = $test->postJson('/api/v1/purchase-orders', wave2PoPayload())->assertCreated()->json('data');

    Sanctum::actingAs(wave2User('penyetuju.po@ruang-obat.test'));
    $test->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertOk();

    Sanctum::actingAs(wave2User('petugas.gudang@ruang-obat.test'));
    $poItem = $order['items'][0];

    $receipt = $test->postJson('/api/v1/receipts', [
        'purchase_order_id' => $order['id'],
        'facility_id' => $order['facility_id'],
        'supplier_id' => $order['supplier_id'],
        'received_at' => now()->toDateString(),
        'items' => [[
            'po_item_id' => $poItem['id'],
            'drug_id' => $poItem['drug_id'],
            'batch_no' => 'BATCH-VOID-01',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 2,
            'qty_base' => 200,
            'fund_source_id' => $order['fund_source_id'],
            'unit_price' => 1200,
        ]],
    ])->assertCreated()->json('data');

    Sanctum::actingAs(wave2User('kepala.gudang@ruang-obat.test'));
    $test->postJson("/api/v1/receipts/{$receipt['id']}/verify")->assertOk();

    $lot = StockLot::query()->where('batch_no', 'BATCH-VOID-01')->firstOrFail();

    return [$order, $receipt, $lot];
}

it('rejects an approved PO and releases committed budget', function () {
    $pembuat = wave2User('pembuat.po@ruang-obat.test');
    $penyetuju = wave2User('penyetuju.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $order = $this->postJson('/api/v1/purchase-orders', wave2PoPayload())->assertCreated()->json('data');

    Sanctum::actingAs($penyetuju);
    $this->postJson("/api/v1/purchase-orders/{$order['id']}/approve")->assertOk();

    $budget = Budget::query()
        ->where('facility_id', wave2DinkesId())
        ->where('fund_source_id', FundSource::query()->where('code', 'APBD_I')->value('id'))
        ->firstOrFail();

    expect((float) $budget->committed)->toBe(240000.0);

    // Reason wajib.
    $this->postJson("/api/v1/purchase-orders/{$order['id']}/reject", [])->assertStatus(422);

    $this->postJson("/api/v1/purchase-orders/{$order['id']}/reject", ['reason' => 'Harga di atas e-Katalog'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_note', 'Harga di atas e-Katalog');

    expect((float) Budget::query()
        ->where('facility_id', wave2DinkesId())
        ->where('fund_source_id', FundSource::query()->where('code', 'APBD_I')->value('id'))
        ->value('committed'))->toBe(0.0);

    $this->assertDatabaseHas('audit_logs', ['event' => 'po.rejected']);
});

it('blocks a maker from rejecting their own PO', function () {
    $pembuat = wave2User('pembuat.po@ruang-obat.test');

    Sanctum::actingAs($pembuat);
    $order = $this->postJson('/api/v1/purchase-orders', wave2PoPayload())->json('data');
    $this->postJson("/api/v1/purchase-orders/{$order['id']}/submit")->assertOk();

    $this->postJson("/api/v1/purchase-orders/{$order['id']}/reject", ['reason' => 'coba'])->assertForbidden();
});

it('voids a posted receipt, restoring stock and budget', function () {
    [$order, $receipt, $lot] = wave2PostedReceipt($this);

    expect((float) $lot->fresh()->qty_on_hand_base)->toBe(200.0);

    // Pembuat tidak boleh mem-void; kepala gudang (verifikator) boleh.
    Sanctum::actingAs(wave2User('petugas.gudang@ruang-obat.test'));
    $this->postJson("/api/v1/receipts/{$receipt['id']}/void", ['reason' => 'Salah input'])->assertForbidden();

    Sanctum::actingAs(wave2User('kepala.gudang@ruang-obat.test'));

    $this->postJson("/api/v1/receipts/{$receipt['id']}/void", [])
        ->assertStatus(422);

    $this->postJson("/api/v1/receipts/{$receipt['id']}/void", ['reason' => 'Salah input qty'])
        ->assertOk()
        ->assertJsonPath('data.status', 'voided')
        ->assertJsonPath('data.void_reason', 'Salah input qty');

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(0.0)
        ->and(StockLedger::query()->where('doc_type', 'RECEIPT_VOID')->count())->toBe(1);

    $voidLedger = StockLedger::query()->where('doc_type', 'RECEIPT_VOID')->firstOrFail();
    expect((float) $voidLedger->qty_out_base)->toBe(200.0)
        ->and((float) $voidLedger->balance_after_base)->toBe(0.0);

    // received_base kembali ke nol dan PO kembali approved.
    expect((float) PurchaseOrderItem::query()->where('purchase_order_id', $order['id'])->value('received_base'))->toBe(0.0)
        ->and(PurchaseOrder::query()->find($order['id'])->status)->toBe('approved');

    // actual pagu dikembalikan ke nol.
    $actual = Budget::query()
        ->where('facility_id', wave2DinkesId())
        ->where('fund_source_id', FundSource::query()->where('code', 'APBD_I')->value('id'))
        ->value('actual');

    expect((float) $actual)->toBe(0.0);

    $this->assertDatabaseHas('audit_logs', ['event' => 'receipt.voided']);

    // Void ganda ditolak.
    $this->postJson("/api/v1/receipts/{$receipt['id']}/void", ['reason' => 'lagi'])->assertStatus(422);
});

it('refuses to void a receipt that is still a draft', function () {
    Sanctum::actingAs(wave2User('petugas.gudang@ruang-obat.test'));

    $receipt = $this->postJson('/api/v1/receipts', [
        'facility_id' => wave2DinkesId(),
        'supplier_id' => Supplier::query()->value('id'),
        'received_at' => now()->toDateString(),
        'items' => [[
            'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
            'batch_no' => 'DRAFT-01',
            'expired_date' => now()->addYear()->format('Y-m'),
            'qty_pack' => 1,
            'qty_base' => 100,
            'fund_source_id' => FundSource::query()->where('code', 'APBD_I')->value('id'),
            'unit_price' => 1200,
        ]],
    ])->assertCreated()->json('data');

    Sanctum::actingAs(wave2User('kepala.gudang@ruang-obat.test'));

    $this->postJson("/api/v1/receipts/{$receipt['id']}/void", ['reason' => 'coba'])->assertStatus(422);
});
