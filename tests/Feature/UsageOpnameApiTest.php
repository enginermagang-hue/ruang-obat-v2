<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
