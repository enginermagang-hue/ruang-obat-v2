<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function masterPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('renders all master data pages for the dinas admin', function () {
    $this->actingAs(masterPageUser('admin@ruang-obat.test'));

    $this->get('/obat')->assertOk()->assertSee('Obat & KFA')->assertSee('Tambah obat')->assertSee('Ubah obat');
    $this->get('/supplier')->assertOk()->assertSee('Supplier')->assertSee('Tambah supplier')->assertSee('Ubah supplier');
    $this->get('/sumber-dana')->assertOk()->assertSee('Sumber Dana & Pagu')->assertSee('Tambah sumber dana')->assertSee('Tambah pagu')->assertSee('Ubah sumber dana')->assertSee('Ubah pagu')->assertSee('aria-roledescription="Rupiah field"', false);
    $this->get('/fasilitas')->assertOk()->assertSee('Fasilitas')->assertSee('Tambah fasilitas')->assertSee('Ubah fasilitas');
});

it('hides management forms from read-only roles', function () {
    $this->actingAs(masterPageUser('operator.pkm@ruang-obat.test'))
        ->get('/obat')
        ->assertOk()
        ->assertSee('Katalog obat')
        ->assertDontSee('Tambah obat')
        ->assertDontSee('\u0022action\u0022:\u0022delete\u0022', false);

    $this->actingAs(masterPageUser('kepala.gudang@ruang-obat.test'))
        ->get('/sumber-dana')
        ->assertOk()
        ->assertSee('Pagu anggaran')
        ->assertDontSee('Tambah sumber dana')
        ->assertDontSee('Tambah pagu')
        ->assertDontSee('\u0022action\u0022:\u0022delete\u0022', false);
});

it('offers delete actions and the reusable confirm dialog to the dinas admin', function () {
    $this->actingAs(masterPageUser('admin@ruang-obat.test'));

    foreach (['/obat', '/supplier', '/sumber-dana', '/fasilitas'] as $page) {
        $this->get($page)
            ->assertOk()
            ->assertSee('\u0022action\u0022:\u0022delete\u0022', false)
            ->assertSee('\u0022label\u0022:\u0022Hapus\u0022', false);
    }

    $this->get('/obat')
        ->assertOk()
        ->assertSee('id="confirm-dialog"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('Konfirmasi tindakan');
});

it('blocks pages for roles without the module permission', function () {
    $this->actingAs(masterPageUser('operator.pustu@ruang-obat.test'));

    $this->get('/supplier')->assertForbidden();
    $this->get('/sumber-dana')->assertForbidden();
});

it('renders an edit-only form without a trigger button', function () {
    $view = $this->blade(
        '<x-form-async id="edit-demo" endpoint="/api/v1/drugs" endpoint-template="/api/v1/drugs/:id" :show-trigger="false" title="Ubah obat" edit-method="put">'
        .'<input type="text" name="generic_name">'
        .'</x-form-async>',
    );

    $view->assertSee('edit-demo-root', false)
        ->assertSee('editMethod', false)
        ->assertDontSee('x-on:click="open()"', false);
});

it('renders the category combobox filter on the drug catalog', function () {
    $this->actingAs(masterPageUser('admin@ruang-obat.test'))
        ->get('/obat')
        ->assertOk()
        ->assertSee('Semua kategori')
        ->assertSee('data-hs-combo-box', false)
        ->assertSee('data-filter-combobox="category"', false);
});

it('includes the parent facility in the facility listing', function () {
    Sanctum::actingAs(masterPageUser('admin@ruang-obat.test'));

    $this->getJson('/api/v1/facilities?q=PUSTU-01')
        ->assertOk()
        ->assertJsonPath('data.0.parent.code', 'PKM-01');
});

it('groups all master data pages under their own navigation group', function () {
    $this->actingAs(masterPageUser('admin@ruang-obat.test'))
        ->get('/obat')
        ->assertOk()
        ->assertSeeInOrder([
            'Operasional',
            'Master Data',
            'Supplier',
            'Obat & KFA',
            'Fasilitas',
            'Sumber Dana & Pagu',
            'Distribusi',
            'Perencanaan',
            'Pengadaan',
            'Purchase Order',
            'Penerimaan',
            'Administrasi',
            'Pengguna',
            'Audit Trail',
        ]);
});
