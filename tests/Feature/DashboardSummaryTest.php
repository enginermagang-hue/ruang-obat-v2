<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function dashboardUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function dashboardLot(string $facilityCode, float $qty, string $batch, string $expiredDate): StockLot
{
    return StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => $expiredDate,
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => $qty,
        'unit_cost' => 1500,
        'last_movement_at' => now()->subDays(3),
    ]);
}

it('returns pagu, stock buckets, and chart flag for the dinas admin', function () {
    dashboardLot('PKM-01', 100, 'DASH-NEAR', now()->addMonths(3)->toDateString());
    dashboardLot('PKM-01', 60, 'DASH-FAR', now()->addMonths(20)->toDateString());

    Sanctum::actingAs(dashboardUser('admin@ruang-obat.test'));

    $response = $this->getJson('/api/v1/dashboard/summary')->assertOk();

    $response
        ->assertJsonPath('data.facility.type', 'DINKES')
        ->assertJsonPath('data.charts.expiry', true)
        ->assertJsonPath('data.stock.total_lots', 2)
        ->assertJsonPath('data.stock.near_ed', 1)
        ->assertJsonPath('data.stock.expired', 0)
        ->assertJsonPath('data.stock.expiry_buckets.0', [
            'key' => 'expired',
            'count' => 0,
            'qty' => 0,
            'url' => route('stock.index', ['ed' => 'expired']),
        ])
        ->assertJsonPath('data.stock.expiry_buckets.1.key', 'lt6')
        ->assertJsonPath('data.stock.expiry_buckets.1.count', 1)
        ->assertJsonPath('data.stock.expiry_buckets.1.qty', 100)
        ->assertJsonPath('data.stock.expiry_buckets.1.url', route('stock.index', ['ed' => 'near6']))
        ->assertJsonPath('data.stock.expiry_buckets.2.key', 'm6_12')
        ->assertJsonPath('data.stock.expiry_buckets.2.count', 0)
        ->assertJsonPath('data.stock.expiry_buckets.3.key', 'gt12')
        ->assertJsonPath('data.stock.expiry_buckets.3.count', 1)
        ->assertJsonPath('data.stock.expiry_buckets.3.qty', 60)
        ->assertJsonPath('data.stock.expiry_buckets.3.url', route('stock.index', ['ed' => 'ok']))
        ->assertJsonPath('data.stock.top_near_ed.0.batch_no', 'DASH-NEAR')
        ->assertJsonPath('data.stock.near_ed_critical', 0);

    $budgets = $response->json('data.budgets');

    expect($budgets)->toBeArray()->not->toBeEmpty()
        ->and(collect($budgets)->pluck('fund_source_code'))->toContain('DAK');

    expect($response->json('data.alerts'))->toBeArray();
    expect($response->json('data.usage_trend.months'))->toBeArray()->toHaveCount(6);
    expect($response->json('data.usage_trend'))->toHaveKeys(['months', 'labels', 'incoming', 'outgoing', 'usage']);
    expect($response->json('data.recent_activity'))->toBeArray();
    expect($response->json('data.operational'))->toHaveKeys(['opname_variance', 'lplpo_fill_rate', 'forecast_accuracy']);
});

it('keeps the pustu dashboard scoped: own facility only and no pagu', function () {
    dashboardLot('PUSTU-01', 30, 'PUSTU-SUMMARY', now()->addMonths(2)->toDateString());
    dashboardLot('PKM-01', 90, 'PKM-SUMMARY', now()->addMonths(2)->toDateString());

    Sanctum::actingAs(dashboardUser('operator.pustu@ruang-obat.test'));

    $this->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('data.facility.type', 'PUSTU')
        ->assertJsonPath('data.charts.expiry', true)
        ->assertJsonPath('data.stock.total_lots', 1)
        ->assertJsonPath('data.stock.top_near_ed.0.batch_no', 'PUSTU-SUMMARY')
        ->assertJsonPath('data.budgets', null)
        ->assertJsonPath('data.approvals', [])
        ->assertJsonPath('data.recent_activity', []);
});

it('omits recent activity for users without audit trail access', function () {
    Sanctum::actingAs(dashboardUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('data.recent_activity', []);
});

it('counts pending approvals only for users with the matching permission', function () {
    PurchaseOrder::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'po_number' => 'PO-DASH-0001',
        'source_channel' => 'VIA_IFK',
        'status' => 'submitted',
        'total_amount' => 500000,
        'created_by' => dashboardUser('pembuat.po@ruang-obat.test')->id,
    ]);

    Sanctum::actingAs(dashboardUser('admin@ruang-obat.test'));

    $approvals = collect($this->getJson('/api/v1/dashboard/summary')->assertOk()->json('data.approvals'));

    expect($approvals->firstWhere('key', 'purchase_order')['count'] ?? null)->toBe(1);

    Sanctum::actingAs(dashboardUser('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('data.approvals', []);
});

it('does not share cached summaries across facilities', function () {
    dashboardLot('PKM-01', 90, 'CACHE-PKM', now()->addMonths(4)->toDateString());
    dashboardLot('PKM-02', 20, 'CACHE-PKM2', now()->addMonths(4)->toDateString());

    Sanctum::actingAs(dashboardUser('operator.pkm@ruang-obat.test'));
    $this->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('data.stock.total_lots', 1)
        ->assertJsonPath('data.stock.top_near_ed.0.batch_no', 'CACHE-PKM');

    Sanctum::actingAs(dashboardUser('operator.pustu@ruang-obat.test'));
    $this->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonPath('data.stock.total_lots', 0);
});
