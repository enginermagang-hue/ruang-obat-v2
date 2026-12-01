<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\Rko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function rkoUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function rkoFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function rkoDrug(): int
{
    return (int) Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id');
}

function rkoLot(int $facilityId, int $drugId, float $qty): void
{
    DB::table('stock_lots')->insert([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'batch_no' => 'RKO-LOT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function rkoUsage(int $facilityId, int $drugId, float $qtyPerMonth): void
{
    $lotId = DB::table('stock_lots')->insertGetId([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'batch_no' => 'RKO-USAGE-LOT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    for ($i = 1; $i <= 12; $i++) {
        DB::table('usages')->insert([
            'facility_id' => $facilityId,
            'stock_lot_id' => $lotId,
            'drug_id' => $drugId,
            'qty_base' => $qtyPerMonth,
            'unit_label' => 'Poli Umum',
            'activity_type' => 'prescription',
            'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
            'used_at' => Carbon::now()->startOfMonth()->subMonths($i)->startOfMonth()->addDays(3)->toDateString(),
            'created_by' => User::query()->value('id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('computes RKO needs with A = (B + C + D) − E', function () {
    $facilityId = rkoFacility('PKM-01');
    $drugId = rkoDrug();

    rkoUsage($facilityId, $drugId, 10); // rata-rata 10/bulan selama 12 bulan
    rkoLot($facilityId, $drugId, 5);

    Sanctum::actingAs(rkoUser('apoteker.pkm@ruang-obat.test'));

    $response = $this->postJson('/api/v1/rkos', [
        'facility_id' => $facilityId,
        'year' => (int) now()->year,
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'distribution_interval_months' => 1,
    ])->assertCreated();

    $line = $response->json('data.lines.0');

    expect((float) $line['avg_usage_12m'])->toBe(10.0)
        ->and((float) $line['stock_end_base'])->toBe(5.0)
        ->and((float) $line['need_base'])->toBe(17.0)
        ->and($response->json('data.source_channel'))->toBe('VIA_IFK')
        ->and($response->json('data.status'))->toBe('draft')
        ->and((int) $response->json('data.created_by'))->toBe(rkoUser('apoteker.pkm@ruang-obat.test')->id);
});

it('rejects duplicate RKO for the same facility and year', function () {
    $facilityId = rkoFacility('PKM-01');
    $drugId = rkoDrug();
    rkoUsage($facilityId, $drugId, 5);

    Sanctum::actingAs(rkoUser('apoteker.pkm@ruang-obat.test'));

    $payload = ['facility_id' => $facilityId, 'year' => (int) now()->year];

    $this->postJson('/api/v1/rkos', $payload)->assertCreated();
    $this->postJson('/api/v1/rkos', $payload)->assertStatus(422);
});

it('enforces maker-checker between facility and verifier', function () {
    $facilityId = rkoFacility('DINKES-01');

    Sanctum::actingAs(rkoUser('kepala.gudang@ruang-obat.test'));

    $rko = $this->postJson('/api/v1/rkos', [
        'facility_id' => $facilityId,
        'year' => (int) now()->year,
        'lines' => [[
            'drug_id' => rkoDrug(),
            'avg_usage_12m' => 10,
            'stock_end_base' => 2,
            'need_base' => 12,
        ]],
    ])->assertCreated()->json('data');

    $this->postJson("/api/v1/rkos/{$rko['id']}/submit")->assertOk();
    // Pembuat tidak boleh memverifikasi.
    $this->postJson("/api/v1/rkos/{$rko['id']}/verify")->assertForbidden();

    Sanctum::actingAs(rkoUser('admin@ruang-obat.test'));

    $this->postJson("/api/v1/rkos/{$rko['id']}/verify")
        ->assertOk()
        ->assertJsonPath('data.status', 'verified');

    $this->postJson("/api/v1/rkos/{$rko['id']}/send")
        ->assertOk()
        ->assertJsonPath('data.status', 'sent');
});

it('does not allow admin to compose an RKO', function () {
    Sanctum::actingAs(rkoUser('admin@ruang-obat.test'));

    // Admin Dinas hanya memverifikasi (PRD §4B), bukan menyusun RKO fasilitas.
    $this->postJson('/api/v1/rkos', [
        'facility_id' => rkoFacility('DINKES-01'),
        'year' => (int) now()->year,
        'lines' => [[
            'drug_id' => rkoDrug(),
            'avg_usage_12m' => 1,
            'stock_end_base' => 0,
            'need_base' => 1,
        ]],
    ])->assertForbidden();

    expect(Rko::query()->count())->toBe(0);
});

it('requires a rejection note and sends only after verification', function () {
    $facilityId = rkoFacility('DINKES-01');

    Sanctum::actingAs(rkoUser('kepala.gudang@ruang-obat.test'));

    $rko = $this->postJson('/api/v1/rkos', [
        'facility_id' => $facilityId,
        'year' => (int) now()->year,
        'lines' => [[
            'drug_id' => rkoDrug(),
            'avg_usage_12m' => 4,
            'stock_end_base' => 1,
            'need_base' => 3,
        ]],
    ])->json('data');

    $this->postJson("/api/v1/rkos/{$rko['id']}/submit")->assertOk();

    Sanctum::actingAs(rkoUser('admin@ruang-obat.test'));

    $this->postJson("/api/v1/rkos/{$rko['id']}/send")->assertStatus(422);

    $this->postJson("/api/v1/rkos/{$rko['id']}/reject", [])->assertStatus(422);

    $this->postJson("/api/v1/rkos/{$rko['id']}/reject", ['rejection_note' => 'Angka tidak sesuai LPLPO'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_note', 'Angka tidak sesuai LPLPO');
});

it('rejects RKO for a facility outside the user scope', function () {
    Sanctum::actingAs(rkoUser('apoteker.pkm@ruang-obat.test'));

    $this->postJson('/api/v1/rkos', [
        'facility_id' => rkoFacility('PKM-02'),
        'year' => (int) now()->year,
    ])->assertForbidden();

    expect(Rko::query()->count())->toBe(0);
});
