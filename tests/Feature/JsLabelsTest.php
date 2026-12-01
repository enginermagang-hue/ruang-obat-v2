<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

/**
 * @return array<string, mixed>
 */
function jsLabelsFromHtml(string $html): array
{
    preg_match('/<script type="application\/json" id="js-labels">(.*?)<\/script>/s', $html, $matches);

    expect($matches[1] ?? null)->not->toBeNull();

    return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
}

it('exposes js labels under the js namespace on app pages', function () {
    $this->actingAs(User::query()->where('email', 'admin@ruang-obat.test')->firstOrFail());

    $labels = jsLabelsFromHtml($this->get('/supplier')->getContent());

    expect($labels['js']['table']['active'])->toBe('Aktif')
        ->and($labels['js']['table']['inactive'])->toBe('Nonaktif')
        ->and($labels['js']['common']['load_failed'])->not->toBeEmpty();
});

it('exposes js labels under the js namespace on the guest layout', function () {
    $labels = jsLabelsFromHtml($this->get('/login')->getContent());

    expect($labels['js']['login']['incomplete'])->toBe('Data yang dikirim belum lengkap.');
});
