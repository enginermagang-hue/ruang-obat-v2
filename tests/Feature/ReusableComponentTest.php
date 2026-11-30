<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function componentUser(): User
{
    return User::query()->where('email', 'admin@ruang-obat.test')->firstOrFail();
}

it('maps enum values to indonesian labels', function () {
    expect(enum_label('po_status', 'submitted'))->toBe('Diajukan')
        ->and(enum_label('facility_type', 'PKM'))->toBe('Puskesmas Induk')
        ->and(enum_label('lot_state', 'QUARANTINE'))->toBe('Karantina')
        ->and(enum_label('po_status', 'unknown_value'))->toBe('unknown_value')
        ->and(enum_label('po_status', null))->toBe('—');
});

it('formats quantities and rupiah without float drift', function () {
    expect(format_qty(1000))->toBe('1.000')
        ->and(format_qty(12.5))->toBe('12,5')
        ->and(format_qty(0))->toBe('0')
        ->and(format_rupiah(1250000))->toBe('Rp 1.250.000');
});

it('renders the component gallery for authenticated users', function () {
    $this->actingAs(componentUser())
        ->get('/dev/components')
        ->assertOk()
        ->assertSee('Galeri komponen')
        ->assertSee('Kedaluwarsa')
        ->assertSee('Habis')
        ->assertSee('Menipis')
        ->assertSee('Aman')
        ->assertSee('Mati')
        ->assertSee('Overstock')
        ->assertSee('Pemisahan tugas')
        ->assertSee('tidak boleh orang yang sama')
        ->assertSee('min-[1600px]')
        ->assertSee('hs-datepicker')
        ->assertSee('data-hs-select')
        ->assertSee('dropdownScope')
        ->assertSee('dropdownAutoPlacement')
        ->assertSee('global-search')
        ->assertSee('Fasilitas (mode server)')
        ->assertSee('Sumber dana (mode simple)')
        ->assertSee('Baris per halaman')
        ->assertSee('Form async')
        ->assertSee('Editor baris dinamis')
        ->assertSee('Advanced inputs')
        ->assertSee('Default file upload')
        ->assertSee('Input-style file picker')
        ->assertSee('Single-image upload')
        ->assertSee('Compact input number')
        ->assertSee('Combo box pencarian obat')
        ->assertSee('PIN input (6 digit)')
        ->assertSee('Pilihan & keamanan')
        ->assertSee('Status dokumen')
        ->assertSee('Notifikasi near-ED')
        ->assertSee('Kata sandi baru')
        ->assertSee('data-hs-strong-password', false)
        ->assertSee('data-hs-strong-password-hints-rule-text', false)
        ->assertSee('role="switch"', false)
        ->assertSee('data-hs-file-upload', false)
        ->assertSee('data-hs-file-upload-trigger', false)
        ->assertSee('data-hs-input-number', false)
        ->assertSee('data-hs-combo-box', false)
        ->assertSee('data-hs-pin-input', false)
        ->assertSee('Batch 3')
        ->assertSee('Penerimaan SBBK')
        ->assertSee('Stock Opname')
        ->assertSee('FEFO')
        ->assertSee('Prediksi bulan berikut')
        ->assertSee('Histori belum cukup')
        ->assertSee('Total SBBK')
        ->assertSee('Sub-unit')
        ->assertSee('demo-form-async');
});

it('validates and accepts the gallery demo form', function () {
    $this->actingAs(componentUser());

    $this->postJson('/dev/components/demo-form', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'type']);

    $this->postJson('/dev/components/demo-form', [
        'name' => 'Puskesmas Uji',
        'email' => 'uji@contoh.go.id',
        'type' => 'PKM',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Puskesmas Uji')
        ->assertJsonPath('data.type', 'PKM');
});

it('requires authentication for the component gallery', function () {
    $this->get('/dev/components')->assertRedirect('/login');
});

it('binds the button loading state from an alpine expression', function () {
    $view = $this->blade(
        '<x-button type="submit" loading-bind="loading" loading-text="Menyimpan…">Simpan</x-button>',
    );

    $view->assertSee('x-bind:aria-busy', false)
        ->assertSee("loading ? 'true' : null", false)
        ->assertSee('Menyimpan…')
        ->assertSee('Simpan')
        ->assertSee('animate-spin', false)
        ->assertSee('x-show="!loading"', false);
});

it('renders the reusable line items editor', function () {
    $columns = [
        ['key' => 'drug_id', 'label' => 'Obat', 'type' => 'select', 'options' => [['value' => 1, 'label' => 'Parasetamol']], 'placeholder' => 'Pilih obat…', 'col' => 'lg:col-span-4'],
        ['key' => 'qty_pack', 'label' => 'Qty', 'type' => 'number', 'default' => 1, 'col' => 'lg:col-span-2'],
        ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'computed', 'product' => ['qty_pack', 'unit_price'], 'format' => 'money', 'total' => true, 'col' => 'lg:col-span-1'],
    ];

    $view = $this->blade(
        '<x-line-items title="Item uji" add-label="Tambah baris" error-prefix="items" :columns="$columns" />',
        ['columns' => $columns],
    );

    $view->assertSee('Item uji')
        ->assertSee('Tambah baris')
        ->assertSee('lineItems', false)
        ->assertSee('Subtotal')
        ->assertSee('drug_id', false)
        ->assertSee('errorPrefix', false);
});

it('allows session authenticated requests to the api', function () {
    $this->actingAs(componentUser())
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'admin@ruang-obat.test');
});
