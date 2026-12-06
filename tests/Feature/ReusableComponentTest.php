<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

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

it('renders grouped data table filters with the shared button component', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="grouped-filter-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'facility', 'label' => 'Facility'],
                ['key' => 'fund_source', 'label' => 'Fund source'],
            ]"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('hs-dropdown-toggle')
        ->toContain('aria-haspopup="true"')
        ->toContain('Filter')
        ->toContain('h-10 px-4 text-sm')
        ->toContain('focus-visible:ring-emerald-600')
        ->toContain('x-bind:class="activeFilterCount > 0 ?');
});

it('renders a responsive skeleton that mirrors the table columns and mobile cards', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="skeleton-table"
            endpoint="/api/v1/test"
            :columns="[
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'batch', 'label' => 'Batch', 'hideOnMobile' => true],
            ]"
            :mobile-card="['quantityLabel' => 'Qty', 'batchCountLabel' => 'Batches', 'batchCountKey' => 'batch_count', 'valueLabel' => 'Value', 'valueKey' => 'value', 'belowMinimumLabel' => 'Low', 'belowMinimumKey' => 'below', 'actionLabel' => 'Detail']"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('table class="w-full"')
        ->toContain('hidden sm:table-cell')
        ->toContain('hidden sm:block')
        ->toContain('grid gap-3 p-3 sm:hidden')
        ->not->toContain('table-fixed');
});

it('renders data table filters in a modal overlay when filter mode is modal', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="modal-filter-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'facility', 'label' => 'Facility'],
            ]"
            filter-mode="modal"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('id="modal-filter-table-filter-modal"')
        ->toContain('class="hs-overlay hidden fixed inset-0 z-[120] overflow-y-auto"')
        ->toContain('data-hs-overlay="#modal-filter-table-filter-modal"')
        ->toContain('role="dialog"')
        ->not->toContain('hs-dropdown-toggle')
        ->not->toContain('data-toolbar-item');
});

it('makes both modal filter close buttons close the dialog', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="modal-close-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="modal"
            :searchable="false"
        />
        BLADE
    );

    // Tombol X di header dan tombol "Tutup" di footer sama-sama memakai
    // toggle deklaratif Preline, bukan `x-on:click` yang bergantung pada
    // lookup selector di `$hsOverlayCollection`.
    expect(substr_count($html, 'data-hs-overlay="#modal-close-table-filter-modal"'))->toBe(3)
        ->and($html)->not->toContain('x-on:click="closeFilterPanel()"');
});

it('renders data table filters in a right side drawer when filter mode is overlay', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="overlay-filter-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="overlay"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('x-ref="filterPanel"')
        ->toContain('id="overlay-filter-table-filter-panel"')
        ->toContain('fixed inset-y-0 right-0 z-[70]')
        ->toContain('translate-x-full')
        ->toContain('aria-modal="true"')
        ->toContain('x-on:click="toggleFilterPanel()"')
        ->toContain('style="--dt-filter-panel-width: 28rem"')
        ->toContain('sm:w-[min(var(--dt-filter-panel-width),100vw)]')
        ->not->toContain('hs-dropdown-toggle')
        ->not->toContain('hs-overlay');
});

it('lets the overlay filter panel width be configured', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="overlay-width-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="overlay"
            filter-panel-width="34rem"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('style="--dt-filter-panel-width: 34rem"')
        ->toContain('w-full flex-col')
        ->toContain('sm:w-[min(var(--dt-filter-panel-width),100vw)]');
});

it('falls back to the default overlay panel width when given an unsafe value', function (string $width) {
    $html = Blade::render(
        <<<BLADE
        <x-data-table
            id="overlay-width-guard-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="overlay"
            filter-panel-width="{$width}"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('style="--dt-filter-panel-width: 28rem"')
        ->not->toContain('color:red');
})->with([
    'css injection' => ['34rem; color:red'],
    'unitless' => ['34'],
    'empty' => [''],
]);

it('keeps a close button in the overlay filter panel', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="overlay-close-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="overlay"
            :searchable="false"
        />
        BLADE
    );

    // Tombol X di header drawer dan tombol "Tutup" di footer.
    expect($html)
        ->toContain('aria-label="Tutup"')
        ->toContain('x-on:click="closeFilterPanel()"')
        ->toContain('Tutup');
});

it('renders data table filter strips above and below the table toolbar', function (string $mode, string $strip) {
    $html = Blade::render(
        <<<BLADE
        <x-data-table
            id="strip-filter-table"
            endpoint="/api/v1/test"
            :columns="[['key' => 'name', 'label' => 'Name']]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="{$mode}"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('data-filter-strip="'.$strip.'"')
        ->not->toContain('hs-dropdown-toggle')
        ->not->toContain('x-ref="filterPanel"')
        ->not->toContain('hs-overlay');
})->with([
    'above' => ['above-table-toolbar', 'above'],
    'below' => ['below-table-toolbar', 'below'],
]);

it('accepts the legacy above/below table header filter mode names', function (string $mode, string $strip) {
    $html = Blade::render(
        <<<BLADE
        <x-data-table
            id="legacy-strip-table"
            endpoint="/api/v1/test"
            :columns="[['key' => 'name', 'label' => 'Name']]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="{$mode}"
            :searchable="false"
        />
        BLADE
    );

    expect($html)->toContain('data-filter-strip="'.$strip.'"');
})->with([
    'above' => ['above-table-header', 'above'],
    'below' => ['below-table-header', 'below'],
]);

it('places the filter strips relative to the toolbar rather than the table header', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="strip-order-table"
            endpoint="/api/v1/test"
            :columns="[['key' => 'name', 'label' => 'Name']]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="below-table-toolbar"
            :searchable="false"
        />
        BLADE
    );

    $toolbarPosition = strpos($html, 'x-ref="filterControls"');
    $stripPosition = strpos($html, 'data-filter-strip="below"');
    $skeletonPosition = strpos($html, 'x-show="loading"');

    expect($toolbarPosition)->toBeLessThan($stripPosition)
        ->and($stripPosition)->toBeLessThan($skeletonPosition);
});

it('places the above toolbar filter strip before the toolbar', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="above-order-table"
            endpoint="/api/v1/test"
            :columns="[['key' => 'name', 'label' => 'Name']]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="above-table-toolbar"
            :searchable="false"
        />
        BLADE
    );

    expect(strpos($html, 'data-filter-strip="above"'))
        ->toBeLessThan(strpos($html, 'x-ref="filterControls"'));
});

it('configures the filter field column count', function () {
    $panel = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="columns-panel-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="modal"
            :filter-columns="2"
            :searchable="false"
        />
        BLADE
    );

    $strip = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="columns-strip-table"
            endpoint="/api/v1/test"
            :columns="[['key' => 'name', 'label' => 'Name']]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="below-table-toolbar"
            :filter-columns="4"
            :searchable="false"
        />
        BLADE
    );

    expect($panel)
        ->toContain('data-filter-group')
        ->toContain('grid grid-cols-1 gap-3 sm:grid-cols-2')
        ->toContain('max-w-2xl')
        ->and($strip)->toContain('grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4');
});

it('renders nested filter groups with a column count per group', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="nested-group-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['columns' => 2, 'filters' => [
                    ['key' => 'from_facility_id', 'label' => 'From'],
                    ['key' => 'to_facility_id', 'label' => 'To'],
                ]],
                ['columns' => 3, 'filters' => [
                    ['key' => 'fund_source_id', 'label' => 'Fund source'],
                    ['key' => 'issued_from', 'label' => 'Issued from'],
                    ['key' => 'issued_to', 'label' => 'Issued to'],
                ]],
            ]"
            filter-mode="below-table-toolbar"
            :searchable="false"
        />
        BLADE
    );

    expect(substr_count($html, 'data-filter-group'))->toBe(2)
        ->and($html)->toContain('data-filter-columns="2"')
        ->and($html)->toContain('data-filter-columns="3"')
        ->and($html)->toContain('grid grid-cols-1 gap-3 sm:grid-cols-2')
        ->and($html)->toContain('grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3')
        ->and($html)->toContain('data-filter-field="from_facility_id"')
        ->and($html)->toContain('data-filter-field="fund_source_id"');
});

it('lets a filter span multiple grid columns', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="colspan-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['columns' => 3, 'filters' => [
                    ['key' => 'period', 'label' => 'Period', 'colSpan' => 2],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'overflow', 'label' => 'Overflow', 'colSpan' => 9],
                ]],
            ]"
            filter-mode="below-table-toolbar"
            :searchable="false"
        />
        BLADE
    );

    // colSpan 2 -> sm:col-span-2; colSpan 9 di grup 3 kolom -> di-clamp ke 3.
    expect($html)
        ->toContain('w-full sm:col-span-2')
        ->toContain('w-full sm:col-span-2 lg:col-span-3')
        ->not->toContain('lg:col-span-9');
});

it('keeps the flat filter list working as a single implicit group', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="flat-group-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'facility', 'label' => 'Facility'],
            ]"
            filter-mode="modal"
            :searchable="false"
        />
        BLADE
    );

    expect(substr_count($html, 'data-filter-group'))->toBe(1)
        ->and($html)->toContain('data-filter-columns="1"')
        ->and($html)->toContain('grid grid-cols-1 gap-3')
        ->and($html)->toContain('data-filter-field="status"')
        ->and($html)->toContain('data-filter-field="facility"');
});

it('lets a group column count override the global filter columns prop', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="group-override-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['columns' => 4, 'filters' => [['key' => 'status', 'label' => 'Status']]],
            ]"
            filter-mode="modal"
            :filter-columns="2"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('data-filter-columns="4"')
        ->toContain('grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4');
});

it('keeps every nested filter key in the alpine config and renders its default', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="nested-config-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[
                ['columns' => 2, 'filters' => [
                    ['key' => 'status', 'label' => 'Status', 'default' => 'active'],
                    ['key' => 'facility', 'label' => 'Facility'],
                ]],
            ]"
            filter-mode="modal"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('\u0022key\u0022:\u0022status\u0022,\u0022default\u0022:\u0022active\u0022')
        ->toContain('\u0022key\u0022:\u0022facility\u0022,\u0022default\u0022:\u0022\u0022')
        ->toContain('data-filter-field="status"')
        ->toContain('data-filter-field="facility"');
});

it('falls back to the dropdown filter mode when given an unknown mode', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-data-table
            id="fallback-filter-table"
            endpoint="/api/v1/test"
            :columns="[]"
            :filters="[['key' => 'status', 'label' => 'Status']]"
            filter-mode="unknown-mode"
            :searchable="false"
        />
        BLADE
    );

    expect($html)
        ->toContain('hs-dropdown-toggle')
        ->not->toContain('data-filter-strip')
        ->not->toContain('x-ref="filterPanel"');
});

it('renders tabs with linked accessible panels and configured variants', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-tabs
            id="account-tabs"
            variant="segmented"
            orientation="vertical"
            selected="security"
            :tabs="[
                ['key' => 'profile', 'label' => 'Profil', 'icon' => 'user'],
                ['key' => 'security', 'label' => 'Keamanan', 'badge' => '2'],
                ['key' => 'disabled', 'label' => 'Nonaktif', 'disabled' => true],
            ]"
        >
            <x-tabs.panel tab="profile">Isi profil</x-tabs.panel>
            <x-tabs.panel tab="security">Isi keamanan</x-tabs.panel>
            <x-tabs.panel tab="disabled">Isi nonaktif</x-tabs.panel>
        </x-tabs>
        BLADE
    );

    expect($html)
        ->toContain('role="tablist"')
        ->toContain('aria-orientation="vertical"')
        ->toContain('role="tab"')
        ->toContain('id="account-tabs-tab-profile"')
        ->toContain('data-hs-tab="#account-tabs-panel-profile"')
        ->toContain('aria-selected="true"')
        ->toContain('id="account-tabs-tab-security"')
        ->toContain('role="tabpanel"')
        ->toContain('class="hidden"')
        ->toContain('aria-labelledby="account-tabs-tab-profile"')
        ->toContain('Isi profil')
        ->toContain('hs-tab-active:bg-white')
        ->toContain('id="account-tabs-panel-profile"')
        ->toContain('class="hidden"')
        ->toContain('aria-disabled="true"')
        ->toContain('id="account-tabs-tab-disabled"');
});

it('renders a formless filter select with merged preline options', function () {
    $html = Blade::render(
        <<<'BLADE'
        <x-inputs.select
            :name="null"
            id="filter-status"
            aria-label="Status"
            placeholder="Semua status"
            :options="[['value' => 'ok', 'label' => 'Tersedia']]"
            :config="['hasSearch' => true, 'optionAllowEmptyOption' => true]"
            size="sm"
        />
        BLADE
    );

    expect($html)
        ->toContain('id="filter-status"')
        ->toContain('aria-label=')
        ->toContain('Status')
        ->toContain('hasSearch')
        ->toContain('optionAllowEmptyOption')
        ->not->toContain('name=');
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
        ->assertSee('xl:hidden')
        ->assertSee('hs-datepicker')
        ->assertSee('data-hs-select')
        ->assertSee('dropdownScope')
        ->assertSee('dropdownAutoPlacement')
        ->assertSee('global-search')
        ->assertSee('Baris per halaman')
        ->assertSee('Form async')
        ->assertSee('Editor baris dinamis')
        ->assertSee('Preline di DOM dinamis')
        ->assertSee('x-preline:select', false)
        ->assertSee('demo_dynamic_drug', false)
        ->assertSee('Baris dengan select & async select Preline')
        ->assertSee('selectConfig(column)', false)
        ->assertSee('config: selectConfig(column)', false)
        ->assertSee('Advanced inputs')
        ->assertSee('Default file upload')
        ->assertSee('Input-style file picker')
        ->assertSee('Single-image upload')
        ->assertSee('Default controls')
        ->assertSee('Horizontal buttons')
        ->assertSee('Tabs')
        ->assertSee('segmented')
        ->assertSee('aria-orientation="vertical"', false)
        ->assertSee('Susunan tombol compact')
        ->assertSee('Ukuran kontrol')
        ->assertSee('Kecil · 32px')
        ->assertSee('Standar · 40px')
        ->assertSee('Besar · 48px')
        ->assertSee('Input rupiah')
        ->assertSee('demo_amount')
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
        ['key' => 'qty_pack', 'label' => 'Qty', 'type' => 'number', 'default' => 1, 'step' => 1, 'min' => 1, 'col' => 'lg:col-span-2'],
        ['key' => 'unit_price', 'label' => 'Harga', 'type' => 'currency', 'min' => 0, 'col' => 'lg:col-span-2'],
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
        ->assertSee('errorPrefix', false)
        ->assertSee('x-preline:select', false)
        ->assertSee('selectConfig(column)', false)
        ->assertSee('x-preline:input-number', false)
        ->assertSee('numberConfig(column)', false)
        ->assertSee('setNumber(row, column, value)', false)
        ->assertSee('rupiahInput', false)
        ->assertSee('fieldId(column, row)', false)
        ->assertSee('syncErrors', false)
        ->assertSee('errorId(column, row)', false);
});

it('renders month columns and option sync mapping in the line items editor', function () {
    $columns = [
        ['key' => 'packaging_id', 'label' => 'Kemasan', 'type' => 'async-select', 'dependsOn' => 'drug_id', 'endpoint' => '/api/v1/drugs/:value/packagings', 'optionLabel' => 'unit_name', 'sync' => ['qty_in_base' => 'qty_in_base'], 'syncDefaults' => ['qty_in_base' => 1], 'col' => 'lg:col-span-3'],
        ['key' => 'expired_date', 'label' => 'ED', 'type' => 'month', 'col' => 'lg:col-span-2'],
        ['key' => 'qty_base', 'label' => 'Qty base', 'type' => 'computed', 'product' => ['qty_pack', 'qty_in_base'], 'format' => 'qty', 'col' => 'lg:col-span-2'],
    ];

    $view = $this->blade(
        '<x-line-items title="Item uji" add-label="Tambah baris" error-prefix="items" :columns="$columns" />',
        ['columns' => $columns],
    );

    $view->assertSee('type="month"', false)
        ->assertSee('column.type === \'month\'', false)
        ->assertSee('qty_in_base', false)
        ->assertSee('syncDefaults', false);
});

it('renders lot columns with a conditional override reason', function () {
    $columns = [
        ['key' => 'batch_no', 'label' => 'Batch / ED', 'type' => 'lot', 'dependsOn' => 'drug_id', 'endpoint' => '/api/v1/stock-lots', 'sync' => ['expired_date' => 'expired_date'], 'col' => 'lg:col-span-4'],
        ['key' => 'reason', 'label' => 'Alasan', 'type' => 'text', 'showWhen' => ['notEmpty' => 'batch_no'], 'col' => 'lg:col-span-2'],
    ];

    $view = $this->blade(
        '<x-line-items title="Item uji" add-label="Tambah baris" error-prefix="items" :columns="$columns" />',
        ['columns' => $columns],
    );

    $view->assertSee("column.type === 'lot'", false)
        ->assertSee('isVisible(column, row)', false)
        ->assertSee('showWhen', false)
        ->assertSee('expired_date', false);
});

it('renders granted inputs in the lplpo sheet for approvers', function () {
    $lines = [[
        'id' => 7,
        'drug_id' => 1,
        'drug' => 'Parasetamol',
        'stock_start_base' => 10,
        'received_base' => 5,
        'provision_base' => 15,
        'usage_base' => 2,
        'stock_end_base' => 13,
        'stock_optimum_base' => 4,
        'requested_base' => 3,
    ]];

    $view = $this->blade(
        '<x-lplpo-sheet :lines="$lines" :show-granted="true" :granted-editable="true" facility="Pustu" />',
        ['lines' => $lines],
    );

    $view->assertSee('data-granted', false)
        ->assertSee('data-line-id="7"', false)
        ->assertSee('Pemberian');
});

it('renders computed differences and photo columns in the line items editor', function () {
    $columns = [
        ['key' => 'physical_qty_base', 'label' => 'Fisik', 'type' => 'number', 'default' => 0, 'col' => 'lg:col-span-2'],
        ['key' => 'system_qty_base', 'label' => 'Sistem', 'type' => 'computed', 'product' => ['system_qty_base'], 'format' => 'qty', 'col' => 'lg:col-span-2'],
        ['key' => 'difference', 'label' => 'Selisih', 'type' => 'computed', 'difference' => ['physical_qty_base', 'system_qty_base'], 'format' => 'signed_qty', 'col' => 'lg:col-span-2'],
        ['key' => 'photo', 'label' => 'Foto', 'type' => 'photo', 'col' => 'lg:col-span-3'],
    ];

    $view = $this->blade(
        '<x-line-items title="Item uji" add-label="Tambah baris" error-prefix="items" :columns="$columns" />',
        ['columns' => $columns],
    );

    $view->assertSee("column.type === 'photo'", false)
        ->assertSee('setFile(row, column, $event)', false)
        ->assertSee('signed_qty', false)
        ->assertSee('difference', false);
});

it('renders the number input with optional dynamic alpine bindings', function () {
    $view = $this->blade(
        '<x-inputs.number :name="null" :label="null" size="md" full-width preline="{ config: numberConfig(column) }" id-expression="fieldId(column, row)" invalid="hasError(column, index)" described-by="errorId(column, row)" />',
    );

    $view->assertSee('inputmode="numeric"', false)
        ->assertSee('h-10', false)
        ->assertSee('flex w-full', false)
        ->assertSee('flex-1', false)
        ->assertDontSee('w-20', false)
        ->assertDontSee("data-hs-input-number='", false)
        ->assertSee('x-preline:input-number="{ config: numberConfig(column) }"', false)
        ->assertSee('x-bind:id="fieldId(column, row)"', false)
        ->assertSee('x-bind:aria-invalid="hasError(column, index)"', false)
        ->assertSee('x-bind:aria-describedby="errorId(column, row)"', false);
});

it('renders input number variants without changing their selected size', function () {
    $horizontal = $this->blade('<x-inputs.number name="qty" label="Qty" variant="horizontal" size="md" :value="1" />');
    $horizontal->assertSee('h-10', false)
        ->assertSee('border-l', false)
        ->assertSeeInOrder(['data-hs-input-number-input', 'data-hs-input-number-decrement', 'data-hs-input-number-increment'], false);

    $default = $this->blade('<x-inputs.number name="qty" label="Qty" variant="default" size="md" :value="1" />');
    $default->assertSee('h-10', false)
        ->assertSee('items-center gap-2', false)
        ->assertSee('rounded-md', false)
        ->assertSeeInOrder(['data-hs-input-number-input', 'data-hs-input-number-decrement', 'data-hs-input-number-increment'], false);

    $compact = $this->blade('<x-inputs.number name="qty" label="Qty" variant="compact" size="md" :value="1" />');
    $compact->assertSee('h-10', false)
        ->assertSee('size-7', false)
        ->assertSeeInOrder(['data-hs-input-number-decrement', 'data-hs-input-number-input', 'data-hs-input-number-increment'], false);
});

it('renders shared control sizes at consistent heights', function () {
    $sm = $this->blade(<<<'BLADE'
        <x-inputs.text name="small_text" size="sm" error="" />
        <x-inputs.select name="small_select" size="sm" error="" />
        <x-inputs.date name="small_date" size="sm" error="" />
        <x-inputs.combobox name="small_combo" size="sm" error="" />
        <x-inputs.number name="small_number" size="sm" error="" />
        <x-inputs.rupiah name="small_rupiah" size="sm" error="" />
        <x-inputs.strong-password name="small_password" size="sm" error="" :show-hints="false" />
        <x-inputs.file-picker size="sm" error="" />
        BLADE);

    $md = $this->blade(<<<'BLADE'
        <x-inputs.text name="medium_text" size="md" error="" />
        <x-inputs.select name="medium_select" size="md" error="" />
        <x-inputs.date name="medium_date" size="md" error="" />
        <x-inputs.combobox name="medium_combo" size="md" error="" />
        <x-inputs.number name="medium_number" size="md" error="" />
        <x-inputs.rupiah name="medium_rupiah" size="md" error="" />
        <x-inputs.strong-password name="medium_password" size="md" error="" :show-hints="false" />
        <x-inputs.file-picker size="md" error="" />
        BLADE);

    $lg = $this->blade(<<<'BLADE'
        <x-inputs.text name="large_text" size="lg" error="" />
        <x-inputs.select name="large_select" size="lg" error="" />
        <x-inputs.date name="large_date" size="lg" error="" />
        <x-inputs.combobox name="large_combo" size="lg" error="" />
        <x-inputs.number name="large_number" size="lg" error="" />
        <x-inputs.rupiah name="large_rupiah" size="lg" error="" />
        <x-inputs.strong-password name="large_password" size="lg" error="" :show-hints="false" />
        <x-inputs.file-picker size="lg" error="" />
        BLADE);

    $sm->assertSee('h-8', false);
    $md->assertSee('h-10', false);
    $lg->assertSee('h-12', false);
});

it('renders the rupiah input with a numeric hidden value', function () {
    $view = $this->blade(
        '<x-inputs.rupiah name="amount" model="form.amount" label="Nominal" :value="1250000" />',
    );

    $view->assertSee('inputmode="numeric"', false)
        ->assertSee('x-modelable="value"', false)
        ->assertSee('x-model="form.amount"', false)
        ->assertSee('name="amount"', false)
        ->assertSee('rupiahInput', false)
        ->assertSee('displayValue', false)
        ->assertSee('1.250.000');
});

it('builds the shared preline select config', function () {
    $config = preline_select_config([
        'hasSearch' => true,
        'placeholder' => 'Cari obat…',
    ]);

    expect($config['hasSearch'])->toBeTrue()
        ->and($config['placeholder'])->toBe('Cari obat…')
        ->and($config['dropdownScope'])->toBe('window')
        ->and($config['dropdownAutoPlacement'])->toBeTrue()
        ->and($config['toggleTag'])->toContain('data-title')
        ->and($config['searchPlaceholder'])->toBe('Cari…');
});

it('allows session authenticated requests to the api', function () {
    $this->actingAs(componentUser())
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'admin@ruang-obat.test');
});
