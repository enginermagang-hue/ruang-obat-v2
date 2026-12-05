<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function globalSearchUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function globalSearchLot(string $facilityCode, string $batch): StockLot
{
    return StockLot::query()->create([
        'facility_id' => Facility::query()->where('code', $facilityCode)->value('id'),
        'drug_id' => Drug::query()->where('generic_name', 'parasetamol')->where('dosage_form', 'TABLET')->value('id'),
        'batch_no' => $batch,
        'expired_date' => now()->addMonths(6)->toDateString(),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 10,
        'unit_cost' => 1000,
    ]);
}

/**
 * @return array<int, array<string, mixed>>
 */
function globalSearchGroups(array $payload): array
{
    return $payload['data']['groups'] ?? [];
}

/**
 * @return array<int, array<string, mixed>>
 */
function globalSearchGroup(array $payload, string $type): array
{
    foreach (globalSearchGroups($payload) as $group) {
        if (($group['type'] ?? null) === $type) {
            return $group['items'] ?? [];
        }
    }

    return [];
}

it('requires authentication and a minimum query length', function () {
    $this->getJson('/api/v1/search?q=parasetamol')->assertUnauthorized();

    Sanctum::actingAs(globalSearchUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/search?q=a')->assertUnprocessable();
    $this->getJson('/api/v1/search')->assertUnprocessable();
});

it('returns grouped results with navigation urls for permitted modules', function () {
    Sanctum::actingAs(globalSearchUser('admin@ruang-obat.test'));

    $response = $this->getJson('/api/v1/search?q=parasetamol')->assertOk();

    $drugs = globalSearchGroup($response->json(), 'drugs');

    expect($drugs)->not->toBeEmpty()
        ->and($drugs[0]['label'])->toContain('parasetamol')
        ->and($drugs[0]['url'])->toContain('/stok/obat/');
});

it('scopes stock lots to visible facilities', function () {
    globalSearchLot('PKM-01', 'SEARCH-PKM-LOT');
    globalSearchLot('PUSTU-01', 'SEARCH-PUSTU-LOT');

    Sanctum::actingAs(globalSearchUser('operator.pkm@ruang-obat.test'));

    $lots = globalSearchGroup($this->getJson('/api/v1/search?q=SEARCH-')->json(), 'stock_lots');

    expect(collect($lots)->pluck('label'))->toContain('Batch SEARCH-PKM-LOT')
        ->and(collect($lots)->pluck('label'))->not->toContain('Batch SEARCH-PUSTU-LOT');
});

it('hides groups the user cannot view', function () {
    Sanctum::actingAs(globalSearchUser('operator.pustu@ruang-obat.test'));

    $response = $this->getJson('/api/v1/search?q=Operator')->assertOk();

    expect(globalSearchGroup($response->json(), 'users'))->toBeEmpty();

    Sanctum::actingAs(globalSearchUser('admin@ruang-obat.test'));

    $adminGroups = globalSearchGroup($this->getJson('/api/v1/search?q=Operator')->json(), 'users');

    expect($adminGroups)->not->toBeEmpty();
});

it('limits each group to five items', function () {
    foreach (range(1, 7) as $index) {
        Drug::query()->create([
            'generic_name' => 'obatsearch '.$index,
            'strength' => '500',
            'dosage_form' => 'TABLET',
            'ucum_unit' => 'MILIGRAM',
            'category' => 'UJI',
            'is_active' => true,
        ]);
    }

    Sanctum::actingAs(globalSearchUser('admin@ruang-obat.test'));

    $drugs = globalSearchGroup($this->getJson('/api/v1/search?q=obatsearch')->json(), 'drugs');

    expect($drugs)->toHaveCount(5);
});

it('filters groups by type when requested', function () {
    Sanctum::actingAs(globalSearchUser('admin@ruang-obat.test'));

    $response = $this->getJson('/api/v1/search?q=parasetamol&type=drugs')->assertOk();

    $types = collect(globalSearchGroups($response->json()))->pluck('type');

    expect($types->all())->toBe(['drugs']);
});
