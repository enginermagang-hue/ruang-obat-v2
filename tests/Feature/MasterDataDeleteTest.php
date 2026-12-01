<?php

use App\Models\Budget;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function deletionUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function deletionDrug(): Drug
{
    return Drug::query()->create([
        'generic_name' => 'obat uji hapus',
        'dosage_form' => 'TABLET',
        'category' => 'UJI',
        'is_active' => true,
    ]);
}

function deletionSupplier(): Supplier
{
    return Supplier::query()->create([
        'name' => 'PBF Uji Hapus',
        'is_active' => true,
    ]);
}

function deletionFacility(string $code = 'UJI-01', ?int $parentId = null): Facility
{
    return Facility::query()->create([
        'code' => $code,
        'name' => 'Fasilitas '.$code,
        'type' => $parentId === null ? 'PKM' : 'PUSTU',
        'parent_id' => $parentId,
        'is_active' => true,
    ]);
}

function deletionFundSource(string $code = 'UJI-DANA'): FundSource
{
    return FundSource::query()->create([
        'code' => $code,
        'name' => 'Sumber Dana '.$code,
        'owner_type' => 'DINKES',
        'tipe_penyaluran' => 'VIA_IFK',
        'is_active' => true,
    ]);
}

it('deletes an unused drug and writes an audit entry', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $drug = deletionDrug();

    $this->deleteJson("/api/v1/drugs/{$drug->id}")
        ->assertOk()
        ->assertJsonPath('data.message', __('master.delete.drug_success'));

    $this->assertSoftDeleted('drugs', ['id' => $drug->id]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'drug.deleted']);
});

it('blocks deleting a drug that already has stock', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $drug = deletionDrug();
    $facility = deletionFacility();

    StockLot::query()->create([
        'facility_id' => $facility->id,
        'drug_id' => $drug->id,
        'batch_no' => 'UJI-001',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => deletionFundSource('UJI-STOK')->id,
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 10,
    ]);

    $this->deleteJson("/api/v1/drugs/{$drug->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', __('master.delete.drug_used'));

    $this->assertNotSoftDeleted('drugs', ['id' => $drug->id]);
});

it('deletes an unused supplier', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $supplier = deletionSupplier();

    $this->deleteJson("/api/v1/suppliers/{$supplier->id}")
        ->assertOk()
        ->assertJsonPath('data.message', __('master.delete.supplier_success'));

    $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'supplier.deleted']);
});

it('blocks deleting a supplier used by a purchase order', function () {
    $admin = deletionUser('admin@ruang-obat.test');
    Sanctum::actingAs($admin);

    $supplier = deletionSupplier();

    PurchaseOrder::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'APBD_I')->value('id'),
        'supplier_id' => $supplier->id,
        'po_number' => 'PO-UJI-001',
        'source_channel' => 'VIA_IFK',
        'status' => 'draft',
        'total_amount' => 0,
        'created_by' => $admin->id,
    ]);

    $this->deleteJson("/api/v1/suppliers/{$supplier->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', __('master.delete.supplier_used'));

    $this->assertNotSoftDeleted('suppliers', ['id' => $supplier->id]);
});

it('deletes an unused facility but blocks a parent with children', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $facility = deletionFacility('UJI-02');

    $this->deleteJson("/api/v1/facilities/{$facility->id}")
        ->assertOk()
        ->assertJsonPath('data.message', __('master.delete.facility_success'));

    $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);

    $parent = deletionFacility('UJI-03');
    deletionFacility('UJI-04', $parent->id);

    $this->deleteJson("/api/v1/facilities/{$parent->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', __('master.delete.facility_used'));

    $this->assertDatabaseHas('facilities', ['id' => $parent->id]);
});

it('deletes an unused fund source but blocks one used by a budget', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $fundSource = deletionFundSource('UJI-05');

    $this->deleteJson("/api/v1/fund-sources/{$fundSource->id}")
        ->assertOk()
        ->assertJsonPath('data.message', __('master.delete.fund_source_success'));

    $this->assertDatabaseMissing('fund_sources', ['id' => $fundSource->id]);

    $used = deletionFundSource('UJI-06');
    $facility = deletionFacility('UJI-07');

    Budget::query()->create([
        'year' => 2030,
        'fund_source_id' => $used->id,
        'facility_id' => $facility->id,
        'pagu' => 1000000,
    ]);

    $this->deleteJson("/api/v1/fund-sources/{$used->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', __('master.delete.fund_source_used'));

    $this->assertDatabaseHas('fund_sources', ['id' => $used->id]);
});

it('deletes an unused budget but blocks one with commitment', function () {
    Sanctum::actingAs(deletionUser('admin@ruang-obat.test'));

    $facility = deletionFacility('UJI-08');
    $fundSource = deletionFundSource('UJI-09');

    $empty = Budget::query()->create([
        'year' => 2031,
        'fund_source_id' => $fundSource->id,
        'facility_id' => $facility->id,
        'pagu' => 2000000,
    ]);

    $this->deleteJson("/api/v1/budgets/{$empty->id}")
        ->assertOk()
        ->assertJsonPath('data.message', __('master.delete.budget_success'));

    $this->assertDatabaseMissing('budgets', ['id' => $empty->id]);

    $committed = Budget::query()->create([
        'year' => 2032,
        'fund_source_id' => $fundSource->id,
        'facility_id' => $facility->id,
        'pagu' => 2000000,
        'committed' => 500000,
    ]);

    $this->deleteJson("/api/v1/budgets/{$committed->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', __('master.delete.budget_used'));

    $this->assertDatabaseHas('budgets', ['id' => $committed->id]);
});

it('forbids deleting master data without the delete permission', function () {
    $drug = deletionDrug();

    Sanctum::actingAs(deletionUser('operator.pkm@ruang-obat.test'));

    $this->deleteJson("/api/v1/drugs/{$drug->id}")->assertForbidden();

    $this->assertNotSoftDeleted('drugs', ['id' => $drug->id]);
});
