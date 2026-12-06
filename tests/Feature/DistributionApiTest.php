<?php

use App\Models\Distribution;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockInTransit;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function distUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function facilityId(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function seedPkmStock(float $qty = 1000): StockLot
{
    return StockLot::query()->create([
        'facility_id' => facilityId('PKM-01'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => 'PKM-BATCH-01',
        'expired_date' => now()->addMonths(6)->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1000,
    ]);
}

it('rejects self-managed source for stock requests', function () {
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'BLUD_PKM')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => Drug::query()->value('id'), 'qty_requested_base' => 10]],
    ])->assertStatus(422);
});

it('runs the full request → SBBK → BAST flow with a shortage', function () {
    $lot = seedPkmStock(1000.0);
    $drugId = (int) $lot->drug_id;
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    // 1. Pustu mengajukan permintaan ke PKM.
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $request = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 300]],
    ])->assertCreated()->json('data');

    $this->postJson("/api/v1/stock-requests/{$request['id']}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    // 2. Apoteker PKM menyetujui (penyetuju ≠ pembuat).
    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/stock-requests/{$request['id']}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    // 3. PKM menerbitkan SBBK; FEFO memilih batch otomatis.
    $distribution = $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'request_id' => $request['id'],
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => $drugId,
            'fund_source_id' => $dak,
            'qty_issued_base' => 300,
        ]],
    ])->assertCreated()->json('data');

    expect($distribution['status'])->toBe('in_transit')
        ->and($distribution['sbbk_number'])->toMatch('/^SBBK-[A-Z0-9]+-\d{4}\/\d{4}$/')
        ->and((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(700.0);

    $this->assertDatabaseHas('stock_ledger', [
        'doc_type' => 'DISTRIBUTION_OUT',
        'doc_number' => $distribution['sbbk_number'],
    ]);

    $this->assertDatabaseHas('stock_in_transit', [
        'distribution_id' => $distribution['id'],
        'status' => 'in_transit',
    ]);

    // 4. Pustu menerima sebagian → BAST + selisih susut-kirim.
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $bast = $this->postJson('/api/v1/bast', [
        'distribution_id' => $distribution['id'],
        'received_at' => now()->toDateString(),
        'items' => [[
            'distribution_item_id' => $distribution['items'][0]['id'],
            'qty_received_base' => 280,
            'discrepancy_reason' => 'short_shipped',
        ]],
    ])->assertCreated()->json('data');

    expect($bast['bast_number'])->toMatch('/^BAST-[A-Z0-9]+-\d{4}\/\d{4}$/')
        ->and($bast['discrepancies'])->toHaveCount(1)
        ->and((float) $bast['discrepancies'][0]['qty_short_base'])->toBe(20.0);

    $pustuLot = StockLot::query()
        ->where('facility_id', facilityId('PUSTU-01'))
        ->where('batch_no', 'PKM-BATCH-01')
        ->firstOrFail();

    expect((float) $pustuLot->qty_on_hand_base)->toBe(280.0);

    $ledger = StockLedger::query()->where('doc_number', $bast['bast_number'])->orderBy('id')->get();

    expect($ledger->pluck('doc_type')->all())->toBe(['DISTRIBUTION_IN', 'SHORTAGE'])
        ->and((float) $ledger[0]->qty_in_base)->toBe(300.0)
        ->and((float) $ledger[1]->qty_out_base)->toBe(20.0)
        ->and((float) $ledger[1]->balance_after_base)->toBe(280.0);

    expect(Distribution::query()->find($distribution['id'])->status)->toBe('partially_received')
        ->and(StockInTransit::query()->where('distribution_id', $distribution['id'])->value('status'))->toBe('shortage')
        ->and($this->getJson('/api/v1/stock-requests/'.$request['id'])->json('data.status'))->toBe('received');
});

it('rejects distribution to a non-child facility', function () {
    seedPkmStock();
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PKM-02'),
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => Drug::query()->value('id'),
            'fund_source_id' => $dak,
            'qty_issued_base' => 10,
        ]],
    ])->assertStatus(422);
});

it('rejects issuing more than available stock', function () {
    seedPkmStock(50.0);
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => Drug::query()->value('id'),
            'fund_source_id' => $dak,
            'qty_issued_base' => 100,
        ]],
    ])->assertStatus(422);
});

it('requires a reason for manual batch override', function () {
    seedPkmStock();
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => Drug::query()->value('id'),
            'fund_source_id' => $dak,
            'qty_issued_base' => 10,
            'batch_no' => 'PKM-BATCH-01',
            'expired_date' => now()->addMonths(6)->toDateString(),
        ]],
    ])->assertStatus(422);
});

it('only allows the receiving facility to create the BAST', function () {
    $lot = seedPkmStock();
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $distribution = $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => $lot->drug_id,
            'fund_source_id' => $dak,
            'qty_issued_base' => 10,
        ]],
    ])->json('data');

    $this->postJson('/api/v1/bast', [
        'distribution_id' => $distribution['id'],
        'items' => [[
            'distribution_item_id' => $distribution['items'][0]['id'],
            'qty_received_base' => 10,
        ]],
    ])->assertForbidden();

    // Penerima (Pustu) boleh.
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/bast', [
        'distribution_id' => $distribution['id'],
        'items' => [[
            'distribution_item_id' => $distribution['items'][0]['id'],
            'qty_received_base' => 10,
        ]],
    ])->assertCreated();
});

it('deletes a draft stock request owned by the requester', function () {
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $requestId = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => Drug::query()->value('id'), 'qty_requested_base' => 10]],
    ])->json('data.id');

    $this->deleteJson("/api/v1/stock-requests/{$requestId}")->assertOk();

    expect(StockRequest::query()->find($requestId))->toBeNull();
    $this->assertDatabaseMissing('stock_request_items', ['request_id' => $requestId]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'stock_request.deleted']);
});

it('refuses to delete a submitted stock request', function () {
    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $requestId = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => Drug::query()->value('id'), 'qty_requested_base' => 10]],
    ])->json('data.id');

    $this->postJson("/api/v1/stock-requests/{$requestId}/submit")->assertOk();

    $this->deleteJson("/api/v1/stock-requests/{$requestId}")
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'draft'));

    expect(StockRequest::query()->find($requestId))->not->toBeNull();
});

it('blocks deleting a stock request from another user or role', function () {
    Sanctum::actingAs(distUser('operator.pkm@ruang-obat.test'));

    $requestId = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PKM-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => Drug::query()->value('id'), 'qty_requested_base' => 10]],
    ])->json('data.id');

    // Fasilitas sama + punya izin, tetapi bukan pembuat.
    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));
    $this->deleteJson("/api/v1/stock-requests/{$requestId}")->assertForbidden();

    // Role tanpa stock_request.delete.
    Sanctum::actingAs(distUser('kepala.gudang@ruang-obat.test'));
    $this->deleteJson("/api/v1/stock-requests/{$requestId}")->assertForbidden();

    expect(StockRequest::query()->find($requestId))->not->toBeNull();
});

it('updates a draft stock request and replaces its items', function () {
    $drugA = (int) Drug::query()->orderBy('id')->value('id');
    $drugB = (int) Drug::query()->orderByDesc('id')->value('id');
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');

    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $requestId = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugA, 'qty_requested_base' => 10]],
    ])->json('data.id');

    $response = $this->putJson("/api/v1/stock-requests/{$requestId}", [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'PROGRAM',
        'fund_source_id' => $dak,
        'period' => now()->addMonth()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugB, 'qty_requested_base' => 25, 'notes' => 'Revisi']],
    ])->assertOk();

    expect($response->json('data.request_type'))->toBe('PROGRAM')
        ->and($response->json('data.items'))->toHaveCount(1)
        ->and((int) $response->json('data.items.0.drug_id'))->toBe($drugB)
        ->and((float) $response->json('data.items.0.qty_requested_base'))->toBe(25.0);

    $this->assertDatabaseMissing('stock_request_items', ['request_id' => $requestId, 'drug_id' => $drugA]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'stock_request.updated']);
});

it('refuses to update a non-draft or other user stock request', function () {
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');
    $drugId = (int) Drug::query()->value('id');
    $payload = fn (): array => [
        'facility_id' => facilityId('PKM-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 10]],
    ];

    Sanctum::actingAs(distUser('operator.pkm@ruang-obat.test'));
    $requestId = $this->postJson('/api/v1/stock-requests', $payload())->json('data.id');

    // Fasilitas sama, tetapi bukan pembuat.
    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));
    $this->putJson("/api/v1/stock-requests/{$requestId}", $payload())->assertForbidden();

    Sanctum::actingAs(distUser('operator.pkm@ruang-obat.test'));
    $this->postJson("/api/v1/stock-requests/{$requestId}/submit")->assertOk();

    $this->putJson("/api/v1/stock-requests/{$requestId}", $payload())
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'draft'));
});

it('rejects a self-managed source when updating a stock request', function () {
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');
    $drugId = (int) Drug::query()->value('id');

    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $requestId = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 10]],
    ])->json('data.id');

    $this->putJson("/api/v1/stock-requests/{$requestId}", [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'BLUD_PKM')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 10]],
    ])->assertStatus(422);
});

it('lets the RS pharmacist request supplies without approving them', function () {
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');
    $drugId = (int) Drug::query()->value('id');

    Sanctum::actingAs(distUser('apoteker.rs@ruang-obat.test'));

    $request = $this->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('RS-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'PROGRAM',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 50]],
    ])->assertCreated()->json('data');

    $this->putJson("/api/v1/stock-requests/{$request['id']}", [
        'facility_id' => facilityId('RS-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'PROGRAM',
        'fund_source_id' => $dak,
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [['drug_id' => $drugId, 'qty_requested_base' => 75]],
    ])->assertOk();

    $this->postJson("/api/v1/stock-requests/{$request['id']}/submit")->assertOk();

    // Persetujuan tetap milik fasilitas induk (Dinas), bukan RS.
    $this->postJson("/api/v1/stock-requests/{$request['id']}/approve")->assertForbidden();

    $other = StockRequest::query()->create([
        'facility_id' => facilityId('RS-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'PROGRAM',
        'fund_source_id' => $dak,
        'request_number' => 'REQ-RS-OTHER-001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'submitted',
        'created_by' => distUser('petugas.penerimaan.rs@ruang-obat.test')->id,
    ]);

    $this->postJson("/api/v1/stock-requests/{$other->id}/approve")->assertForbidden();
});

/**
 * Alur Pustu → PKM sampai SBBK terbit (stok PKM disiapkan).
 *
 * @return array<string, mixed>
 */
function issuePustuDistribution(): array
{
    seedPkmStock();

    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $request = test()->postJson('/api/v1/stock-requests', [
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'period' => now()->startOfMonth()->toDateString(),
        'items' => [[
            'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
            'qty_requested_base' => 20,
        ]],
    ])->assertCreated()->json('data');

    test()->postJson("/api/v1/stock-requests/{$request['id']}/submit")->assertOk();

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    test()->postJson("/api/v1/stock-requests/{$request['id']}/approve")->assertOk();

    return test()->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'request_id' => $request['id'],
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'items' => [[
            'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'qty_issued_base' => 20,
        ]],
    ])->assertCreated()->json('data');
}

it('lets the warehouse chief see and approve incoming requests from puskesmas', function () {
    $dak = FundSource::query()->where('code', 'DAK')->value('id');
    $maker = distUser('operator.pkm@ruang-obat.test');

    $request = StockRequest::query()->create([
        'facility_id' => facilityId('PKM-01'),
        'parent_facility_id' => facilityId('DINKES-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'request_number' => 'REQ-PKM-IFK-0001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'submitted',
        'created_by' => $maker->id,
    ]);

    $request->items()->create([
        'drug_id' => Drug::query()->firstOrFail()->id,
        'qty_requested_base' => 50,
    ]);

    Sanctum::actingAs(distUser('kepala.gudang@ruang-obat.test'));

    $this->getJson('/api/v1/stock-requests?status=submitted')
        ->assertOk()
        ->assertJsonFragment(['request_number' => 'REQ-PKM-IFK-0001']);

    $this->postJson("/api/v1/stock-requests/{$request->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect((float) $request->items()->firstOrFail()->qty_approved_base)->toBe(50.0);
});

it('reports in-transit aging in the distribution list', function () {
    $distribution = issuePustuDistribution();

    $response = $this->getJson('/api/v1/distributions?status=in_transit')
        ->assertOk()
        ->assertJsonFragment(['sbbk_number' => $distribution['sbbk_number']]);

    $row = collect($response->json('data'))->firstWhere('id', $distribution['id']);

    expect($row)->not->toBeNull()
        ->and($row)->toHaveKey('in_transit_days')
        ->and($row['in_transit_days'])->toBe(0);
});

it('filters the list by fund source and issue date range', function () {
    $dak = (int) FundSource::query()->where('code', 'DAK')->value('id');
    $apbd = (int) FundSource::query()->where('code', 'APBD_I')->value('id');

    $make = fn (string $number, int $fundSourceId, string $issuedAt): Distribution => Distribution::query()->create([
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-01'),
        'sbbk_number' => $number,
        'fund_source_id' => $fundSourceId,
        'status' => 'in_transit',
        'issued_at' => $issuedAt,
        'total_value' => 10000,
    ]);

    $inside = $make('SBBK-FILTER-INSIDE', $dak, now()->subDays(2)->toDateTimeString());
    $outsideDate = $make('SBBK-FILTER-OUTSIDE-DATE', $dak, now()->subMonths(3)->toDateTimeString());
    $outsideFund = $make('SBBK-FILTER-OUTSIDE-FUND', $apbd, now()->subDays(2)->toDateTimeString());

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $range = now()->subWeek()->toDateString().'&to='.now()->toDateString();

    $this->getJson("/api/v1/distributions?from={$range}")
        ->assertOk()
        ->assertJsonFragment(['sbbk_number' => $inside->sbbk_number])
        ->assertJsonMissing(['sbbk_number' => $outsideDate->sbbk_number]);

    $this->getJson("/api/v1/distributions?fund_source_id={$dak}&from={$range}")
        ->assertOk()
        ->assertJsonFragment(['sbbk_number' => $inside->sbbk_number])
        ->assertJsonMissing(['sbbk_number' => $outsideFund->sbbk_number]);
});

it('rejects a request reference that does not match the sbbk header', function () {
    seedPkmStock();

    $dak = FundSource::query()->where('code', 'DAK')->value('id');

    $request = StockRequest::query()->create([
        'facility_id' => facilityId('PUSTU-01'),
        'parent_facility_id' => facilityId('PKM-01'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => $dak,
        'request_number' => 'REQ-MISMATCH-0001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'approved',
        'created_by' => distUser('operator.pustu@ruang-obat.test')->id,
    ]);

    $request->items()->create([
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'qty_requested_base' => 10,
        'qty_approved_base' => 10,
    ]);

    Sanctum::actingAs(distUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/distributions', [
        'from_facility_id' => facilityId('PKM-01'),
        'to_facility_id' => facilityId('PUSTU-02'),
        'request_id' => $request->id,
        'fund_source_id' => $dak,
        'items' => [[
            'drug_id' => $request->items()->firstOrFail()->drug_id,
            'fund_source_id' => $dak,
            'qty_issued_base' => 5,
        ]],
    ])->assertStatus(422)->assertJsonValidationErrors('request_id');
});

it('stores and serves the signed bast file to authorized users only', function () {
    Storage::fake('local');

    $distribution = issuePustuDistribution();

    Sanctum::actingAs(distUser('operator.pustu@ruang-obat.test'));

    $bast = $this->post('/api/v1/bast', [
        'distribution_id' => $distribution['id'],
        'items' => [[
            'distribution_item_id' => $distribution['items'][0]['id'],
            'qty_received_base' => 20,
        ]],
        'signed_file' => UploadedFile::fake()->create('bast.pdf', 120, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data');

    expect($bast['signed_file_path'])->not->toBeNull();

    Storage::disk('local')->assertExists($bast['signed_file_path']);

    $this->get("/api/v1/bast/{$bast['id']}/signed-file")->assertOk();

    Sanctum::actingAs(distUser('apoteker.rs@ruang-obat.test'));

    $this->get("/api/v1/bast/{$bast['id']}/signed-file")->assertForbidden();
});
