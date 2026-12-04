<?php

use App\Exports\SupplierSheetExport;
use App\Imports\SupplierRowsImport;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Export\SupplierExportData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function supplierImportUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

/**
 * @param  array<int, array<int, mixed>>  $rows
 * @param  array<int, string>|null  $headings
 */
function supplierSpreadsheet(array $rows, ?array $headings = null): UploadedFile
{
    $headings ??= (new SupplierExportData)->headings();

    $content = ExcelFacade::raw(
        new SupplierSheetExport($rows, $headings, __('master.suppliers.import.data_sheet'), ['B', 'C']),
        Excel::XLSX,
    );

    $path = tempnam(sys_get_temp_dir(), 'supplier-import-');
    $file = $path.'.xlsx';

    rename($path, $file);
    file_put_contents($file, $content);

    return new UploadedFile(
        $file,
        'suppliers.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('exports suppliers as xlsx and records the audit trail', function () {
    $this->actingAs(supplierImportUser('admin@ruang-obat.test'));

    $this->get('/supplier/export')
        ->assertOk()
        ->assertDownload();

    $this->assertDatabaseHas('audit_logs', [
        'event_group' => 'MASTER',
        'event' => 'supplier.exported',
    ]);
});

it('filters the supplier export by search and active status', function () {
    $target = Supplier::query()->where('name', 'PT PBF Contoh Sejahtera')->firstOrFail();
    $target->forceFill(['is_active' => false])->save();

    $this->actingAs(supplierImportUser('admin@ruang-obat.test'));

    $response = $this->get('/supplier/export?q='.urlencode('Contoh Sejahtera').'&is_active=0');

    $response->assertOk()->assertDownload();

    $rows = ExcelFacade::toCollection(new SupplierRowsImport, $response->getFile()->getPathname())->first();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['nama_pbf'])->toBe('PT PBF Contoh Sejahtera')
        ->and($rows->first()['aktif'])->toBe(__('common.state.inactive'));
});

it('downloads the import template with data and guide sheets', function () {
    $this->actingAs(supplierImportUser('admin@ruang-obat.test'));

    $this->get('/supplier/template')
        ->assertOk()
        ->assertDownload('template-import-supplier.xlsx');

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'supplier.template_downloaded',
    ]);
});

it('imports new suppliers and updates existing ones by name', function () {
    Sanctum::actingAs(supplierImportUser('admin@ruang-obat.test'));

    $existing = Supplier::query()->where('name', 'PT PBF Contoh Sejahtera')->firstOrFail();

    $file = supplierSpreadsheet([
        ['PT PBF Contoh Sejahtera', 'PBF-BARU-001', 'CDOB-BARU-001', 'Jl. Baru No. 9', '0700-000009', 'baru@pbf.test', 'Aktif'],
        ['PT Supplier Import Baru', 'PBF-IMP-001', 'CDOB-IMP-001', 'Jl. Impor No. 1', '0700-000010', 'impor@pbf.test', 'Nonaktif'],
    ]);

    $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.created', 1)
        ->assertJsonPath('data.updated', 1)
        ->assertJsonPath('data.failed', 0)
        ->assertJsonPath('data.errors', []);

    $existing->refresh();

    expect($existing->pbf_license_no)->toBe('PBF-BARU-001')
        ->and($existing->address)->toBe('Jl. Baru No. 9');

    $created = Supplier::query()->where('name', 'PT Supplier Import Baru')->firstOrFail();

    expect((bool) $created->is_active)->toBeFalse();

    $this->assertDatabaseHas('audit_logs', ['event' => 'supplier.imported']);
});

it('saves valid rows and reports invalid rows with their line numbers', function () {
    Sanctum::actingAs(supplierImportUser('admin@ruang-obat.test'));

    $file = supplierSpreadsheet([
        ['PT Valid Import Satu', 'PBF-OK-1', '', '', '', 'valid@pbf.test', '1'],
        ['PT Invalid Import Dua', 'PBF-BAD-1', '', '', '', 'bukan-email', '1'],
    ]);

    $response = $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(1)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.row'))->toBe(3);

    $this->assertDatabaseHas('suppliers', ['name' => 'PT Valid Import Satu']);
    $this->assertDatabaseMissing('suppliers', ['name' => 'PT Invalid Import Dua']);
});

it('rejects duplicate names inside the file', function () {
    Sanctum::actingAs(supplierImportUser('admin@ruang-obat.test'));

    $file = supplierSpreadsheet([
        ['PT Duplikat Import', 'PBF-DUP-1', '', '', '', 'dup@pbf.test', '1'],
        ['pt duplikat import', 'PBF-DUP-2', '', '', '', 'dup2@pbf.test', '1'],
    ]);

    $response = $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(1)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.row'))->toBe(3);
});

it('does not silently restore a soft-deleted supplier', function () {
    $deleted = Supplier::query()->where('name', 'PT Distribusi Farmasi Contoh')->firstOrFail();
    $deleted->delete();

    Sanctum::actingAs(supplierImportUser('admin@ruang-obat.test'));

    $file = supplierSpreadsheet([
        ['PT Distribusi Farmasi Contoh', 'PBF-DEL-1', '', '', '', 'del@pbf.test', '1'],
    ]);

    $response = $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])->assertOk();

    expect($response->json('data.created'))->toBe(0)
        ->and($response->json('data.failed'))->toBe(1)
        ->and($response->json('data.errors.0.message'))->toBe(__('master.suppliers.import.soft_deleted'));

    $this->assertSoftDeleted('suppliers', ['id' => $deleted->id]);
});

it('rejects files without a recognizable name header', function () {
    Sanctum::actingAs(supplierImportUser('admin@ruang-obat.test'));

    $file = supplierSpreadsheet([
        ['PT Tanpa Header', '', '', '', '', '', '1'],
    ], ['foo', 'bar', 'baz', 'qux', 'quux', 'corge', 'grault']);

    $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('file');
});

it('forbids import and export without the required permissions', function () {
    Sanctum::actingAs(supplierImportUser('operator.pustu@ruang-obat.test'));

    $file = supplierSpreadsheet([
        ['PT Tidak Boleh Import', '', '', '', '', 'no@pbf.test', '1'],
    ]);

    $this->post('/api/v1/suppliers/import', ['file' => $file], ['Accept' => 'application/json'])->assertForbidden();

    $this->actingAs(supplierImportUser('operator.pustu@ruang-obat.test'));
    $this->get('/supplier/export')->assertForbidden();
});
