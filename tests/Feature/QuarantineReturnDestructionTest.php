<?php

use App\Models\Destruction;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\QuarantineLot;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function disUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function dinkes(): int
{
    return (int) Facility::query()->where('code', 'DINKES-01')->value('id');
}

function makeLot(float $qty, string $state = 'AVAILABLE', string $batch = 'DSP-LOT-01'): StockLot
{
    return StockLot::query()->create([
        'facility_id' => dinkes(),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => now()->addMonths(2)->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => $state,
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1000,
    ]);
}

it('quarantines an available lot and blocks distribution state', function () {
    $lot = makeLot(100.0);

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $response = $this->postJson('/api/v1/quarantine-lots', [
        'stock_lot_id' => $lot->id,
        'reason' => 'expired',
    ])->assertCreated();

    expect($response->json('data.label_code'))->toMatch('/^QRN-[A-Z0-9]+-\d{4}\/\d{4}$/')
        ->and(StockLot::query()->find($lot->id)->state)->toBe('QUARANTINE')
        ->and(StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe('100.0000');

    // Lot yang sudah karantina tidak bisa dikarantina dua kali.
    $this->postJson('/api/v1/quarantine-lots', [
        'stock_lot_id' => $lot->id,
        'reason' => 'damaged',
    ])->assertStatus(422);
});

it('returns stock to the supplier with ledger RETURN_OUT', function () {
    $lot = makeLot(100.0, 'QUARANTINE');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $return = $this->postJson('/api/v1/returns', [
        'facility_id' => dinkes(),
        'stock_lot_id' => $lot->id,
        'qty_base' => 40,
        'ttrb_no' => 'TTRB-001/2026',
        'rma_no' => 'RMA-001',
    ])->assertCreated()->json('data');

    // Pengirim belum boleh sebelum approve.
    $this->postJson("/api/v1/returns/{$return['id']}/ship")->assertStatus(422);

    Sanctum::actingAs(disUser('admin@ruang-obat.test'));
    $this->postJson("/api/v1/returns/{$return['id']}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));
    $this->postJson("/api/v1/returns/{$return['id']}/ship")
        ->assertOk()
        ->assertJsonPath('data.status', 'shipped');

    expect((float) StockLot::query()->find($lot->id)->qty_on_hand_base)->toBe(60.0);

    $ledger = StockLedger::query()->where('doc_type', 'RETURN_OUT')->firstOrFail();

    expect((float) $ledger->qty_out_base)->toBe(40.0)
        ->and((float) $ledger->balance_after_base)->toBe(60.0)
        ->and($ledger->doc_number)->toBe('TTRB-001/2026');

    $this->postJson("/api/v1/returns/{$return['id']}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');
});

it('rejects return quantity above lot balance', function () {
    $lot = makeLot(10.0, 'QUARANTINE');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $this->postJson('/api/v1/returns', [
        'facility_id' => dinkes(),
        'stock_lot_id' => $lot->id,
        'qty_base' => 50,
        'ttrb_no' => 'TTRB-002/2026',
    ])->assertStatus(422);

    expect(StockLedger::query()->count())->toBe(0);
});

it('destroys quarantined stock only after BA approval', function () {
    $lot = makeLot(100.0, 'QUARANTINE', 'DSP-LOT-02');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $ba = $this->postJson('/api/v1/destructions', [
        'facility_id' => dinkes(),
        'method' => 'Insinerasi',
        'scheduled_at' => now()->addWeek()->toDateString(),
        'witness_1' => 'Saksi Satu',
        'witness_2' => 'Saksi Dua',
        'witness_role' => 'Dinas Kesehatan',
        'items' => [['stock_lot_id' => $lot->id, 'qty_base' => 30]],
    ])->assertCreated()->json('data');

    expect($ba['ba_number'])->toMatch('/^MUSNAH-[A-Z0-9]+-\d{4}\/\d{4}$/')
        ->and($ba['status'])->toBe('draft');

    // Eksekusi sebelum approve ditolak.
    $this->postJson("/api/v1/destructions/{$ba['id']}/execute")->assertForbidden();

    // Pembuat tidak berwenang approve (hanya Admin).
    $this->postJson("/api/v1/destructions/{$ba['id']}/approve")->assertForbidden();

    Sanctum::actingAs(disUser('admin@ruang-obat.test'));

    $this->postJson("/api/v1/destructions/{$ba['id']}/execute")->assertStatus(422);

    $this->postJson("/api/v1/destructions/{$ba['id']}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $this->postJson("/api/v1/destructions/{$ba['id']}/execute")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    $updated = StockLot::query()->find($lot->id);

    expect((float) $updated->qty_on_hand_base)->toBe(70.0)
        ->and($updated->state)->toBe('QUARANTINE');

    $ledger = StockLedger::query()->where('doc_type', 'DESTRUCTION')->firstOrFail();

    expect((float) $ledger->qty_out_base)->toBe(30.0)
        ->and((float) $ledger->balance_after_base)->toBe(70.0)
        ->and($ledger->reason)->toBe('Insinerasi');

    expect(Destruction::query()->find($ba['id'])->executed_at)->not->toBeNull();
});

it('refuses to destroy stock that is not quarantined', function () {
    $lot = makeLot(50.0, 'AVAILABLE', 'DSP-LOT-03');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $this->postJson('/api/v1/destructions', [
        'facility_id' => dinkes(),
        'method' => 'Insinerasi',
        'witness_1' => 'Saksi Satu',
        'witness_2' => 'Saksi Dua',
        'witness_role' => 'Dinas Kesehatan',
        'items' => [['stock_lot_id' => $lot->id, 'qty_base' => 5]],
    ])->assertStatus(422);

    expect(Destruction::query()->count())->toBe(0);
});

it('tracks quarantine labels uniquely', function () {
    $first = makeLot(10.0, 'AVAILABLE', 'LOT-A');
    $second = makeLot(10.0, 'AVAILABLE', 'LOT-B');

    Sanctum::actingAs(disUser('kepala.gudang@ruang-obat.test'));

    $labelA = $this->postJson('/api/v1/quarantine-lots', ['stock_lot_id' => $first->id, 'reason' => 'damaged'])
        ->json('data.label_code');
    $labelB = $this->postJson('/api/v1/quarantine-lots', ['stock_lot_id' => $second->id, 'reason' => 'expired'])
        ->json('data.label_code');

    expect($labelA)->not->toBe($labelB)
        ->and(QuarantineLot::query()->count())->toBe(2);
});
