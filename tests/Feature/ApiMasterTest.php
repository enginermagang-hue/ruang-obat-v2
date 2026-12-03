<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function apiUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('rejects unauthenticated requests', function () {
    $this->getJson('/api/v1/drugs')->assertUnauthorized();
});

it('issues a token on login and returns the profile', function () {
    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ruang-obat.test',
        'password' => 'password',
        'device_name' => 'pest',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.expires_in_minutes', 1440)
        ->assertJsonPath('data.user.email', 'admin@ruang-obat.test')
        ->assertJsonStructure(['data' => ['token', 'user' => ['roles', 'permissions', 'facility']]]);

    $token = $response->json('data.token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.facility.code', 'DINKES-01')
        ->assertJsonPath('data.two_factor_required', true);

    $this->assertDatabaseHas('audit_logs', ['event' => 'login.success', 'user_id' => apiUser('admin@ruang-obat.test')->id]);
});

it('rejects bad credentials and inactive accounts', function () {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ruang-obat.test',
        'password' => 'salah',
    ])->assertUnauthorized();

    apiUser('operator.pkm@ruang-obat.test')->forceFill(['status' => 'suspended'])->save();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'operator.pkm@ruang-obat.test',
        'password' => 'password',
    ])->assertForbidden();
});

it('lists drugs with pagination and search', function () {
    Sanctum::actingAs(apiUser('operator.pustu@ruang-obat.test'));

    $response = $this->getJson('/api/v1/drugs?q=parasetamol&per_page=5&sort=generic_name');

    $response->assertOk()
        ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']])
        ->assertJsonPath('meta.per_page', 5);

    foreach ($response->json('data') as $row) {
        expect(str_contains(strtolower($row['generic_name']), 'parasetamol'))->toBeTrue();
    }
});

it('filters drugs by exact category', function () {
    Sanctum::actingAs(apiUser('operator.pustu@ruang-obat.test'));

    $drug = Drug::query()->whereNotNull('category')->firstOrFail();

    $response = $this->getJson('/api/v1/drugs?category='.urlencode($drug->category))->assertOk();

    expect($response->json('meta.total'))->toBeGreaterThan(0);

    foreach ($response->json('data') as $row) {
        expect($row['category'])->toBe($drug->category);
    }

    $this->getJson('/api/v1/drugs?category='.urlencode('KATEGORI-TIDAK-ADA'))
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

it('lists distinct drug categories', function () {
    Sanctum::actingAs(apiUser('operator.pustu@ruang-obat.test'));

    $response = $this->getJson('/api/v1/drugs/categories')->assertOk();
    $categories = $response->json('data');

    expect($categories)->toBeArray()->not->toBeEmpty()
        ->and($categories)->toBe(array_values(array_unique($categories)));

    $sorted = $categories;
    sort($sorted);
    expect($categories)->toBe($sorted);

    expect(in_array(Drug::query()->whereNotNull('category')->value('category'), $categories, true))->toBeTrue();
});

it('enforces permissions on master mutations', function () {
    Sanctum::actingAs(apiUser('admin@ruang-obat.test'));

    $payload = [
        'generic_name' => 'amiodaron',
        'strength' => '200',
        'dosage_form' => 'TABLET',
        'ucum_unit' => 'MILIGRAM',
        'category' => 'OBAT KARDIOVASKULAR > ANTIARITMIA',
        'abc_class' => 'B',
        'ven_class' => 'N',
        'min_stock_base' => 100,
        'near_ed_months' => 6,
        'is_active' => true,
    ];

    $this->postJson('/api/v1/drugs', $payload)
        ->assertCreated()
        ->assertJsonPath('data.generic_name', 'amiodaron');

    expect(Drug::query()->where('generic_name', 'amiodaron')->exists())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', ['event' => 'drug.created']);

    Sanctum::actingAs(apiUser('operator.pustu@ruang-obat.test'));

    $this->postJson('/api/v1/drugs', $payload)->assertForbidden();
});

it('validates payloads', function () {
    Sanctum::actingAs(apiUser('admin@ruang-obat.test'));

    $this->postJson('/api/v1/drugs', ['generic_name' => '', 'abc_class' => 'Z'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['generic_name', 'dosage_form', 'category', 'abc_class']);
});

it('scopes facility listing to visible facilities', function () {
    $pustu = apiUser('operator.pustu@ruang-obat.test');
    $admin = apiUser('admin@ruang-obat.test');

    Sanctum::actingAs($pustu);
    $pustuResponse = $this->getJson('/api/v1/facilities')->assertOk();
    expect($pustuResponse->json('meta.total'))->toBe(1)
        ->and($pustuResponse->json('data.0.code'))->toBe('PUSTU-01');

    Sanctum::actingAs($admin);
    $adminResponse = $this->getJson('/api/v1/facilities')->assertOk();
    expect($adminResponse->json('meta.total'))->toBe(8);

    Sanctum::actingAs($pustu);
    $this->postJson('/api/v1/facilities', [
        'code' => 'X-01',
        'name' => 'Fasilitas Uji',
        'type' => 'PKM',
    ])->assertForbidden();
});

it('limits budgets to the accessible facility tree', function () {
    Sanctum::actingAs(apiUser('apoteker.pkm@ruang-obat.test'));

    $response = $this->getJson('/api/v1/budgets?year='.now()->year)->assertOk();

    $facilityIds = collect($response->json('data'))->pluck('facility_id')->unique()->values();
    $pkmId = Facility::query()->where('code', 'PKM-01')->value('id');

    expect($response->json('meta.total'))->toBe(2)
        ->and($facilityIds->all())->toBe([$pkmId]);
});

it('manages packagings nested under a drug', function () {
    Sanctum::actingAs(apiUser('admin@ruang-obat.test'));

    $drug = Drug::query()->where('generic_name', 'amiodaron')->first()
        ?? Drug::query()->create([
            'generic_name' => 'amiodaron',
            'strength' => '200',
            'dosage_form' => 'TABLET',
            'category' => 'OBAT KARDIOVASKULAR > ANTIARITMIA',
            'min_stock_base' => 0,
            'near_ed_months' => 6,
            'is_active' => true,
        ]);

    $this->postJson("/api/v1/drugs/{$drug->id}/packagings", [
        'level' => 1,
        'unit_name' => 'Strip',
        'qty_in_base' => 10,
        'is_default_purchase' => false,
    ])->assertCreated()->assertJsonPath('data.unit_name', 'Strip');

    $this->getJson("/api/v1/drugs/{$drug->id}/packagings")
        ->assertOk()
        ->assertJsonPath('meta.total', 1);

    // Kemasan milik obat lain tidak boleh diakses lewat id obat ini.
    $other = Drug::query()->where('id', '!=', $drug->id)->firstOrFail();

    $this->getJson("/api/v1/drugs/{$other->id}/packagings/".$drug->packagings()->first()->id)
        ->assertNotFound();
});
