<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\Usage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function stockUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function lotAt(string $facilityCode, float $qty, string $batch = 'LOT-01'): StockLot
{
    return StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1200,
    ]);
}

it('records usage and writes the ledger', function () {
    $lot = lotAt('PUSTU-01', 100.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 30,
        'unit_label' => 'Poli Umum',
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated()
        ->assertJsonPath('data.activity_type', 'prescription');

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(70.0);

    $ledger = StockLedger::query()->where('doc_type', 'USAGE')->firstOrFail();

    expect((float) $ledger->qty_out_base)->toBe(30.0)
        ->and((float) $ledger->balance_after_base)->toBe(70.0);
});

it('rejects usage beyond lot balance', function () {
    $lot = lotAt('PUSTU-01', 10.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 50,
        'activity_type' => 'procedure',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertStatus(422);

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(10.0)
        ->and(StockLedger::query()->count())->toBe(0);
});

it('rejects usage on a lot from another facility', function () {
    $lot = lotAt('PKM-01', 100.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 5,
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertForbidden();
});

it('runs opname draft → pending → approved with adjustment ledger', function () {
    $lot = lotAt('PUSTU-01', 100.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $opname = $this->postJson('/api/v1/stock-opnames', [
        'facility_id' => $lot->facility_id,
        'period' => now()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 92,
            'reason' => 'Rusak kemasan saat penyimpanan',
        ]],
    ])->assertCreated()->json('data');

    expect((float) $opname['lines'][0]['system_qty_base'])->toBe(100.0)
        ->and((float) $opname['lines'][0]['diff_base'])->toBe(-8.0);

    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'pending');

    // Pembuat tidak boleh menyetujui (BR-06).
    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/approve")->assertForbidden();

    Sanctum::actingAs(stockUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(92.0);

    $ledger = StockLedger::query()->where('doc_type', 'OPNAME_ADJ')->firstOrFail();

    expect((float) $ledger->qty_out_base)->toBe(8.0)
        ->and((float) $ledger->balance_after_base)->toBe(92.0)
        ->and($ledger->reason)->toContain('Rusak kemasan');
});

it('applies positive opname differences as stock in', function () {
    $lot = lotAt('PUSTU-01', 50.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $opname = $this->postJson('/api/v1/stock-opnames', [
        'facility_id' => $lot->facility_id,
        'period' => now()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 54,
            'reason' => 'Salah hitung sebelumnya',
        ]],
    ])->assertCreated()->json('data');

    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/submit")->assertOk();

    Sanctum::actingAs(stockUser('apoteker.pkm@ruang-obat.test'));
    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/approve")->assertOk();

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(54.0);

    $ledger = StockLedger::query()->where('doc_type', 'OPNAME_ADJ')->firstOrFail();

    expect((float) $ledger->qty_in_base)->toBe(4.0)
        ->and((float) $ledger->balance_after_base)->toBe(54.0);
});

it('rejects opname lines from another facility', function () {
    $foreignLot = lotAt('PKM-01', 100.0);
    $pustuFacility = Facility::query()->where('code', 'PUSTU-01')->value('id');

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/stock-opnames', [
        'facility_id' => $pustuFacility,
        'period' => now()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $foreignLot->id,
            'physical_qty_base' => 10,
            'reason' => 'Uji lintas fasilitas',
        ]],
    ])->assertStatus(422);

    expect(StockLedger::query()->count())->toBe(0);
});

it('records a usage batch atomically', function () {
    $first = lotAt('PUSTU-01', 100.0, 'BATCH-A');
    $second = lotAt('PUSTU-01', 50.0, 'BATCH-B');

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages/batch', [
        'facility_id' => $first->facility_id,
        'used_at' => now()->toDateString(),
        'activity_type' => 'prescription',
        'items' => [
            ['stock_lot_id' => $first->id, 'drug_id' => $first->drug_id, 'qty_base' => 10, 'fund_source_id' => $first->fund_source_id],
            ['stock_lot_id' => $second->id, 'drug_id' => $second->drug_id, 'qty_base' => 5, 'fund_source_id' => $second->fund_source_id],
        ],
    ])->assertCreated();

    expect(Usage::query()->count())->toBe(2)
        ->and(StockLedger::query()->where('doc_type', 'USAGE')->count())->toBe(2)
        ->and((float) StockLot::query()->find($first->id)->qty_on_hand_base)->toBe(90.0)
        ->and((float) StockLot::query()->find($second->id)->qty_on_hand_base)->toBe(45.0);
});

it('rolls back the whole usage batch when one line is invalid', function () {
    $lot = lotAt('PUSTU-01', 20.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages/batch', [
        'facility_id' => $lot->facility_id,
        'used_at' => now()->toDateString(),
        'activity_type' => 'procedure',
        'items' => [
            ['stock_lot_id' => $lot->id, 'drug_id' => $lot->drug_id, 'qty_base' => 5, 'fund_source_id' => $lot->fund_source_id],
            ['stock_lot_id' => $lot->id, 'drug_id' => $lot->drug_id, 'qty_base' => 999, 'fund_source_id' => $lot->fund_source_id],
        ],
    ])->assertStatus(422);

    expect(Usage::query()->count())->toBe(0)
        ->and(StockLedger::query()->count())->toBe(0)
        ->and((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(20.0);
});

it('blocks patient usage at the IFK but allows damaged stock', function () {
    $lot = lotAt('DINKES-01', 100.0);

    Sanctum::actingAs(stockUser('kepala.gudang@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 5,
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertStatus(422);

    $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 5,
        'activity_type' => 'damaged',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated();
});

it('voids a usage and restores the lot balance', function () {
    $lot = lotAt('PUSTU-01', 100.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $usage = $this->postJson('/api/v1/usages', [
        'facility_id' => $lot->facility_id,
        'stock_lot_id' => $lot->id,
        'drug_id' => $lot->drug_id,
        'qty_base' => 30,
        'activity_type' => 'prescription',
        'fund_source_id' => $lot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated()->json('data');

    $this->postJson("/api/v1/usages/{$usage['id']}/void", ['reason' => 'Salah input qty'])
        ->assertForbidden();

    Sanctum::actingAs(stockUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/usages/{$usage['id']}/void", ['reason' => 'Salah input qty'])
        ->assertOk()
        ->assertJsonPath('data.void_reason', 'Salah input qty');

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(100.0)
        ->and(StockLedger::query()->where('doc_type', 'USAGE_VOID')->count())->toBe(1);

    $this->postJson("/api/v1/usages/{$usage['id']}/void", ['reason' => 'Void ulang'])
        ->assertStatus(422);
});

it('limits the usage list to the user facility', function () {
    $pustuLot = lotAt('PUSTU-01', 50.0, 'PUSTU-LIST');
    $pkmLot = lotAt('PKM-01', 50.0, 'PKM-LIST');

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $pustuLot->facility_id,
        'stock_lot_id' => $pustuLot->id,
        'drug_id' => $pustuLot->drug_id,
        'qty_base' => 1,
        'activity_type' => 'prescription',
        'fund_source_id' => $pustuLot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated();

    Sanctum::actingAs(stockUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/usages', [
        'facility_id' => $pkmLot->facility_id,
        'stock_lot_id' => $pkmLot->id,
        'drug_id' => $pkmLot->drug_id,
        'qty_base' => 1,
        'activity_type' => 'prescription',
        'fund_source_id' => $pkmLot->fund_source_id,
        'used_at' => now()->toDateString(),
    ])->assertCreated();

    $rows = $this->getJson('/api/v1/usages')->assertOk()->json('data');

    expect($rows)->toHaveCount(1)
        ->and((int) $rows[0]['facility_id'])->toBe((int) $pkmLot->facility_id);
});

it('allows a zero difference opname without writing an adjustment ledger', function () {
    $lot = lotAt('PUSTU-01', 40.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $opname = $this->postJson('/api/v1/stock-opnames', [
        'facility_id' => $lot->facility_id,
        'period' => now()->startOfMonth()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 40,
        ]],
    ])->assertCreated()->json('data');

    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/submit")->assertOk();

    Sanctum::actingAs(stockUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/stock-opnames/{$opname['id']}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect(StockLedger::query()->where('doc_type', 'OPNAME_ADJ')->count())->toBe(0)
        ->and((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(40.0);
});

it('stores and serves the opname proof photo', function () {
    Storage::fake('local');

    $lot = lotAt('PUSTU-01', 40.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $opname = $this->post('/api/v1/stock-opnames', [
        'facility_id' => $lot->facility_id,
        'period' => now()->startOfMonth()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 38,
            'reason' => 'Kemasan penyok',
            'photo' => UploadedFile::fake()->create('opname.png', 100, 'image/png'),
        ]],
    ], ['Accept' => 'application/json'])->assertCreated()->json('data');

    $line = $opname['lines'][0];

    expect($line['photo_path'])->not->toBeNull();
    Storage::disk('local')->assertExists($line['photo_path']);

    $this->get("/api/v1/stock-opnames/{$opname['id']}/lines/{$line['id']}/photo")->assertOk();

    Sanctum::actingAs(stockUser('apoteker.rs@ruang-obat.test'));

    $this->get("/api/v1/stock-opnames/{$opname['id']}/lines/{$line['id']}/photo")->assertForbidden();
});

it('updates and deletes a draft opname owned by its maker', function () {
    $lot = lotAt('PUSTU-01', 40.0);

    Sanctum::actingAs(stockUser('operator.pustu@ruang-obat.test'));

    $opname = $this->postJson('/api/v1/stock-opnames', [
        'facility_id' => $lot->facility_id,
        'period' => now()->startOfMonth()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 38,
            'reason' => 'Hitung awal',
        ]],
    ])->assertCreated()->json('data');

    $this->putJson("/api/v1/stock-opnames/{$opname['id']}", [
        'facility_id' => $lot->facility_id,
        'period' => now()->startOfMonth()->toDateString(),
        'lines' => [[
            'stock_lot_id' => $lot->id,
            'physical_qty_base' => 35,
            'reason' => 'Hitung ulang',
        ]],
    ])->assertOk()
        ->assertJsonPath('data.lines.0.physical_qty_base', '35.0000');

    expect(StockOpname::query()->find($opname['id'])->lines()->value('diff_base'))->toBe('-5.0000');

    $this->deleteJson("/api/v1/stock-opnames/{$opname['id']}")->assertOk();

    expect(StockOpname::query()->find($opname['id']))->toBeNull();
});
