<?php

use App\Imports\DrugRowsImport;
use App\Models\Drug;
use App\Models\User;
use App\Services\Export\ArraySheetExport;
use App\Services\Export\DrugExportData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function drugImportUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

/**
 * @param  array<int, array<int, mixed>>  $rows
 * @param  array<int, string>|null  $headings
 */
function drugSpreadsheet(array $rows, ?array $headings = null): UploadedFile
{
    $headings ??= (new DrugExportData)->headings();

    $content = ExcelFacade::raw(
        new ArraySheetExport($rows, $headings, __('master.drugs.import.data_sheet')),
        Excel::XLSX,
    );

    $path = tempnam(sys_get_temp_dir(), 'drug-import-');
    $file = $path.'.xlsx';

    rename($path, $file);
    file_put_contents($file, $content);

    return new UploadedFile(
        $file,
        'obat.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

/**
 * Satu baris data urut mengikuti DrugExportData::headings().
 *
 * @param  array<string, mixed>  $overrides
 * @return array<int, mixed>
 */
function drugRow(array $overrides = []): array
{
    $columns = [
        'generic_name' => '',
        'brand_name' => '',
        'strength' => '',
        'dosage_form' => '',
        'ucum_unit' => '',
        'category' => '',
        'kfa_poak' => '',
        'kfa_bza' => '',
        'kfa_pov' => '',
        'kfa_poa' => '',
        'abc' => '',
        'ven' => '',
        'near_ed' => '',
        'lasa' => '',
        'high_alert' => '',
        'narcotic' => '',
        'vaccine' => '',
        'active' => '',
    ];

    return array_values(array_replace($columns, $overrides));
}

it('exports drugs as xlsx and records the audit trail', function () {
    $this->actingAs(drugImportUser('admin@ruang-obat.test'));

    $this->get('/obat/export')
        ->assertOk()
        ->assertDownload();

    $this->assertDatabaseHas('audit_logs', [
        'event_group' => 'MASTER',
        'event' => 'drug.exported',
    ]);
});

it('filters the drug export by search, category, and active status', function () {
    $target = Drug::query()->where('generic_name', 'amoksisilin')->where('strength', '500')->firstOrFail();
    $target->forceFill(['is_active' => false])->save();

    $this->actingAs(drugImportUser('admin@ruang-obat.test'));

    $response = $this->get(
        '/obat/export?q='.urlencode('amoksisilin')
        .'&category='.urlencode('ANTIINFEKSI > ANTIBAKTERI')
        .'&is_active=0'
    );

    $response->assertOk()->assertDownload();

    $rows = ExcelFacade::toCollection(new DrugRowsImport, $response->getFile()->getPathname())->first();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['nama_generik'])->toBe('amoksisilin')
        ->and($rows->first()['aktif'])->toBe(__('common.state.inactive'));
});

it('downloads the import template with data and guide sheets', function () {
    $this->actingAs(drugImportUser('admin@ruang-obat.test'));

    $this->get('/obat/template')
        ->assertOk()
        ->assertDownload('template-import-obat.xlsx');

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'drug.template_downloaded',
    ]);
});

it('imports new drugs and updates existing ones by natural key', function () {
    Sanctum::actingAs(drugImportUser('admin@ruang-obat.test'));

    $existing = Drug::query()
        ->where('generic_name', 'parasetamol')
        ->where('strength', '500')
        ->where('dosage_form', 'TABLET')
        ->firstOrFail();

    $file = drugSpreadsheet([
        drugRow([
            'generic_name' => 'parasetamol',
            'brand_name' => 'Sanmol',
            'strength' => '500',
            'dosage_form' => 'TABLET',
            'category' => $existing->category,
            'abc' => 'B',
            'ven' => 'V',
            'near_ed' => 9,
            'lasa' => 'Ya',
            'high_alert' => 'Tidak',
            'active' => 'Nonaktif',
        ]),
        drugRow([
            'generic_name' => 'obat impor uji',
            'brand_name' => 'Uji',
            'strength' => '250',
            'dosage_form' => 'KAPSUL',
            'ucum_unit' => 'MILIGRAM',
            'category' => 'KATEGORI UJI',
            'kfa_poak' => '94000001',
            'abc' => 'A',
            'ven' => 'E',
            'near_ed' => 6,
            'active' => 'Ya',
        ]),
    ]);

    $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.created', 1)
        ->assertJsonPath('data.updated', 1)
        ->assertJsonPath('data.failed', 0)
        ->assertJsonPath('data.errors', []);

    $existing->refresh();

    expect($existing->brand_name)->toBe('Sanmol')
        ->and($existing->abc_class)->toBe('B')
        ->and($existing->ven_class)->toBe('V')
        ->and((int) $existing->near_ed_months)->toBe(9)
        ->and((bool) $existing->is_lasa)->toBeTrue()
        ->and((bool) $existing->is_active)->toBeFalse();

    $created = Drug::query()->where('generic_name', 'obat impor uji')->firstOrFail();

    expect((string) $created->kfa_poak_code)->toBe('94000001')
        ->and((bool) $created->is_active)->toBeTrue()
        ->and((bool) $created->is_high_alert)->toBeFalse();

    $this->assertDatabaseHas('audit_logs', ['event' => 'drug.imported']);
});

it('saves valid rows and reports invalid rows with their line numbers', function () {
    Sanctum::actingAs(drugImportUser('admin@ruang-obat.test'));

    $file = drugSpreadsheet([
        drugRow([
            'generic_name' => 'obat valid uji',
            'strength' => '10',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
        ]),
        drugRow([
            'generic_name' => 'obat invalid uji',
            'strength' => '20',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
            'kfa_poak' => '123',
            'abc' => 'Z',
        ]),
    ]);

    $response = $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(1)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.row'))->toBe(3);

    $this->assertDatabaseHas('drugs', ['generic_name' => 'obat valid uji']);
    $this->assertDatabaseMissing('drugs', ['generic_name' => 'obat invalid uji']);
});

it('rejects duplicate natural keys inside the file', function () {
    Sanctum::actingAs(drugImportUser('admin@ruang-obat.test'));

    $file = drugSpreadsheet([
        drugRow([
            'generic_name' => 'obat duplikat uji',
            'strength' => '10',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
        ]),
        drugRow([
            'generic_name' => 'OBAT DUPLIKAT UJI',
            'strength' => '10',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
            'kfa_poak' => '94000002',
        ]),
    ]);

    $response = $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(1)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.row'))->toBe(3);
});

it('does not silently restore a soft-deleted drug', function () {
    $deleted = Drug::query()->create([
        'generic_name' => 'obat uji hapus',
        'strength' => '10',
        'dosage_form' => 'TABLET',
        'category' => 'KATEGORI UJI',
    ]);
    $deleted->delete();

    Sanctum::actingAs(drugImportUser('admin@ruang-obat.test'));

    $file = drugSpreadsheet([
        drugRow([
            'generic_name' => 'obat uji hapus',
            'strength' => '10',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
        ]),
    ]);

    $response = $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(0)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.message'))->toBe(__('master.drugs.import.soft_deleted'));

    $this->assertSoftDeleted('drugs', ['id' => $deleted->id]);
});

it('rejects files without a recognizable name header', function () {
    Sanctum::actingAs(drugImportUser('admin@ruang-obat.test'));

    $file = drugSpreadsheet(
        [['foo', 'bar', 'baz', 'qux', 'quux', 'corge', 'grault']],
        ['foo', 'bar', 'baz', 'qux', 'quux', 'corge', 'grault'],
    );

    $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('file');
});

it('shows import controls only to roles that can manage drugs', function () {
    $this->actingAs(drugImportUser('admin@ruang-obat.test'))
        ->get('/obat')
        ->assertOk()
        ->assertSee('id="drug-import"', false)
        ->assertSee('/obat/template', false)
        ->assertSee('/obat/export', false);

    $this->actingAs(drugImportUser('operator.pkm@ruang-obat.test'))
        ->get('/obat')
        ->assertOk()
        ->assertDontSee('id="drug-import"', false)
        ->assertDontSee('/obat/template', false)
        ->assertSee('/obat/export', false);
});

it('forbids import without manage permission and export without drug read', function () {
    Sanctum::actingAs(drugImportUser('operator.pustu@ruang-obat.test'));

    $file = drugSpreadsheet([
        drugRow([
            'generic_name' => 'obat tak boleh impor',
            'strength' => '10',
            'dosage_form' => 'TABLET',
            'category' => 'KATEGORI UJI',
        ]),
    ]);

    $this->post('/api/v1/drugs/import', ['file' => $file], ['Accept' => 'application/json'])->assertForbidden();

    // drug:read tetap mengizinkan ekspor (konsisten dengan daftar obat).
    $this->actingAs(drugImportUser('operator.pustu@ruang-obat.test'));
    $this->get('/obat/export')->assertOk();

    $this->actingAs(User::factory()->create());
    $this->get('/obat/export')->assertForbidden();
});
