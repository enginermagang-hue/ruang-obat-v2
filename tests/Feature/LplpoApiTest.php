<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function lplpoUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function lplpoFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function lplpoDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

function lplpoLedger(int $facilityId, int $drugId, float $qtyIn, Carbon $at, string $docType = 'RECEIPT', float $qtyOut = 0.0): void
{
    DB::table('stock_ledger')->insert([
        'facility_id' => $facilityId,
        'stock_lot_id' => null,
        'drug_id' => $drugId,
        'batch_no' => 'LEDGER-01',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'doc_type' => $docType,
        'doc_id' => 1,
        'doc_number' => 'DOC-'.uniqid(),
        'qty_in_base' => $qtyIn,
        'qty_out_base' => $qtyOut,
        'balance_after_base' => 0,
        'reason' => null,
        'created_by' => User::query()->value('id'),
        'created_at' => $at,
    ]);
}

function lplpoUsage(int $facilityId, int $drugId, float $qty, Carbon $date, ?Carbon $voidedAt = null): void
{
    DB::table('usages')->insert([
        'facility_id' => $facilityId,
        'stock_lot_id' => DB::table('stock_lots')->insertGetId([
            'facility_id' => $facilityId,
            'drug_id' => $drugId,
            'batch_no' => 'USAGE-LOT-'.substr(uniqid(), -6),
            'expired_date' => now()->addYear()->toDateString(),
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'state' => 'AVAILABLE',
            'qty_on_hand_base' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
        'drug_id' => $drugId,
        'qty_base' => $qty,
        'unit_label' => 'Poli Umum',
        'activity_type' => 'prescription',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'used_at' => $date->toDateString(),
        'created_by' => User::query()->value('id'),
        'created_at' => $now ?? now(),
        'updated_at' => now(),
        'voided_at' => $voidedAt,
    ]);
}

it('computes LPLPO using the Juknis formulas', function () {
    $facilityId = lplpoFacility('PUSTU-01');
    $drugId = lplpoDrug();
    $period = Carbon::now()->startOfMonth();

    lplpoLedger($facilityId, $drugId, 100, $period->copy()->subMonth());
    lplpoLedger($facilityId, $drugId, 50, $period->copy()->addDays(2));
    lplpoLedger($facilityId, $drugId, 0, $period->copy()->addDays(5), 'USAGE', 80);
    lplpoUsage($facilityId, $drugId, 80, $period->copy()->addDays(5));

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $response = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'distribution_interval_months' => 1,
    ])->assertCreated();

    $line = $response->json('data.lines.0');

    expect((float) $line['stock_start_base'])->toBe(100.0)
        ->and((float) $line['received_base'])->toBe(50.0)
        ->and((float) $line['provision_base'])->toBe(150.0)
        ->and((float) $line['usage_base'])->toBe(80.0)
        ->and((float) $line['stock_end_base'])->toBe(70.0)
        ->and((float) $line['stock_optimum_base'])->toBe(176.0)
        ->and((float) $line['requested_base'])->toBe(106.0);

    $this->assertDatabaseHas('audit_logs', ['event' => 'lplpo.generated']);
});

it('sums three months for a quarterly LPLPO', function () {
    $facilityId = lplpoFacility('PUSTU-01');
    $drugId = lplpoDrug();
    $period = Carbon::now()->startOfMonth()->subMonths(3);

    lplpoLedger($facilityId, $drugId, 100, $period->copy()->subMonth());
    lplpoUsage($facilityId, $drugId, 10, $period->copy()->addDays(2));
    lplpoUsage($facilityId, $drugId, 20, $period->copy()->addMonth()->addDays(2));
    lplpoUsage($facilityId, $drugId, 30, $period->copy()->addMonths(2)->addDays(2));

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $response = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
        'period_type' => 'QUARTERLY',
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'distribution_interval_months' => 1,
    ])->assertCreated();

    $line = $response->json('data.lines.0');

    expect((float) $line['usage_base'])->toBe(60.0)
        ->and($response->json('data.period_type'))->toBe('QUARTERLY');
});

it('excludes voided usage from the LPLPO usage column', function () {
    $facilityId = lplpoFacility('PUSTU-01');
    $drugId = lplpoDrug();
    $period = Carbon::now()->startOfMonth();

    lplpoLedger($facilityId, $drugId, 100, $period->copy()->subMonth());
    lplpoUsage($facilityId, $drugId, 80, $period->copy()->addDays(5), now());

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $response = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'distribution_interval_months' => 1,
    ])->assertCreated();

    $line = $response->json('data.lines.0');

    expect((float) $line['usage_base'])->toBe(0.0)
        ->and((float) $line['stock_optimum_base'])->toBe(0.0);
});

it('consolidates puskesmas report with sub-unit snapshots', function () {
    $pkmId = lplpoFacility('PKM-01');
    $pustuId = lplpoFacility('PUSTU-01');
    $drugId = lplpoDrug();
    $period = Carbon::now()->startOfMonth();

    // Stok gudang PKM sendiri.
    lplpoLedger($pkmId, $drugId, 500, $period->copy()->subMonth());
    // Stok Pustu anak.
    lplpoLedger($pustuId, $drugId, 40, $period->copy()->subMonth());
    lplpoUsage($pustuId, $drugId, 10, $period->copy()->addDay());

    Sanctum::actingAs(lplpoUser('apoteker.pkm@ruang-obat.test'));

    $response = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $pkmId,
        'period_month' => $period->format('Y-m'),
    ])->assertCreated();

    $line = $response->json('data.lines.0');

    expect((float) $line['stock_start_base'])->toBe(540.0)
        ->and((float) $line['usage_base'])->toBe(10.0)
        ->and($response->json('data.sub_units'))->toHaveCount(2);

    $snapshot = $response->json('data.sub_units.0.snapshot_json');

    expect($snapshot['facility']['code'])->toBe('PUSTU-01')
        ->and($snapshot['lines'])->not->toBeEmpty();
});

it('rejects duplicate period for the same facility', function () {
    $facilityId = lplpoFacility('PUSTU-01');
    $period = Carbon::now()->startOfMonth();

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
    ])->assertCreated();

    $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
    ])->assertStatus(422);
});

it('runs submit → approve with separation of duties and granted quantities', function () {
    $facilityId = lplpoFacility('PUSTU-01');
    $period = Carbon::now()->startOfMonth();

    lplpoLedger($facilityId, lplpoDrug(), 10, $period->copy()->subMonth());

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $report = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $facilityId,
        'period_month' => $period->format('Y-m'),
    ])->json('data');

    $this->postJson("/api/v1/lplpo-reports/{$report['id']}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    // Pembuat tidak boleh menyetujui.
    $this->postJson("/api/v1/lplpo-reports/{$report['id']}/approve")->assertForbidden();

    Sanctum::actingAs(lplpoUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson("/api/v1/lplpo-reports/{$report['id']}/approve", [
        'lines' => [[
            'lplpo_line_id' => $report['lines'][0]['id'],
            'granted_base' => 5,
        ]],
    ])->assertOk()
        ->assertJsonPath('data.status', 'approved')
        ->assertJsonPath('data.lines.0.granted_base', '5.0000');
});

it('excludes in-transit stock from the destination report', function () {
    $pustuId = lplpoFacility('PUSTU-01');
    $pkmId = lplpoFacility('PKM-01');
    $drugId = lplpoDrug();
    $period = Carbon::now()->startOfMonth();

    // SBBK keluar dari PKM tetapi belum ada BAST: hanya OUT di PKM, tanpa IN di Pustu.
    lplpoLedger($pkmId, $drugId, 100, $period->copy()->subMonth());
    lplpoLedger($pkmId, $drugId, 0, $period->copy()->addDay(), 'DISTRIBUTION_OUT', 40);

    Sanctum::actingAs(lplpoUser('operator.pustu@ruang-obat.test'));

    $report = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $pustuId,
        'period_month' => $period->format('Y-m'),
    ])->assertCreated()->json('data');

    expect($report['lines'])->toBe([]);

    Sanctum::actingAs(lplpoUser('apoteker.pkm@ruang-obat.test'));

    $pkmReport = $this->postJson('/api/v1/lplpo-reports', [
        'facility_id' => $pkmId,
        'period_month' => $period->format('Y-m'),
    ])->assertCreated()->json('data');

    $line = $pkmReport['lines'][0];

    expect((float) $line['stock_end_base'])->toBe(60.0);
});
