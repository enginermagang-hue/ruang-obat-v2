<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('renders the global search palette in the app layout', function () {
    $user = User::query()->where('email', 'admin@ruang-obat.test')->firstOrFail();

    $this->actingAs($user)
        ->get('/obat')
        ->assertOk()
        ->assertSee('global-search', false)
        ->assertSee('global-search-results', false)
        ->assertSee('Buka pencarian global');
});
