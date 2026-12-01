<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('keeps pustu pages under 500 KB and without the expiry chart', function () {
    $user = User::query()->where('email', 'operator.pustu@ruang-obat.test')->firstOrFail();

    foreach (['/dashboard', '/stok', '/pemakaian'] as $path) {
        $started = microtime(true);

        $response = $this->actingAs($user)->get($path)->assertOk();

        $elapsed = microtime(true) - $started;
        $size = strlen((string) $response->getContent());

        expect($size)->toBeLessThan(500 * 1024)
            ->and($elapsed)->toBeLessThan(5.0);

        if ($path === '/dashboard') {
            $response->assertDontSee('expiryChart(', false);
        }
    }
});

it('caps pagination at 100 rows per page', function () {
    $user = User::query()->where('email', 'operator.pustu@ruang-obat.test')->firstOrFail();

    $this->actingAs($user)
        ->getJson('/api/v1/stock-lots?per_page=500')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 100);
});
