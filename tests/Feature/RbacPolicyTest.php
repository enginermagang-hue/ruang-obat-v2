<?php

use App\Models\AuditLog;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\StockLot;
use App\Models\StockRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\StockLotPolicy;
use App\Support\FacilityQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function userByEmail(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('auto-discovers policies for models', function () {
    expect(Gate::getPolicyFor(PurchaseOrder::class))->toBeInstanceOf(PurchaseOrderPolicy::class)
        ->and(Gate::getPolicyFor(StockLot::class))->toBeInstanceOf(StockLotPolicy::class)
        ->and(Gate::getPolicyFor(AuditLog::class))->toBeInstanceOf(AuditLogPolicy::class);
});

it('enforces maker-checker separation of duties on purchase orders', function () {
    $pembuat = userByEmail('pembuat.po@ruang-obat.test');
    $penyetuju = userByEmail('penyetuju.po@ruang-obat.test');
    $admin = userByEmail('admin@ruang-obat.test');

    $order = PurchaseOrder::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'APBD_I')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'po_number' => 'PO-RBAC-001',
        'source_channel' => 'VIA_IFK',
        'status' => 'submitted',
        'total_amount' => 1000,
        'created_by' => $pembuat->id,
    ]);

    expect($pembuat->can('create', PurchaseOrder::class))->toBeTrue()
        ->and($pembuat->can('approve', $order))->toBeFalse()
        ->and($penyetuju->can('approve', $order))->toBeTrue()
        ->and($penyetuju->can('create', PurchaseOrder::class))->toBeFalse()
        ->and($admin->can('view', $order))->toBeTrue();

    // SoD: pembuat tidak boleh menyetujui dokumen miliknya walau punya izin approve.
    $selfApproval = PurchaseOrder::query()->create([
        'facility_id' => $order->facility_id,
        'fund_source_id' => $order->fund_source_id,
        'supplier_id' => $order->supplier_id,
        'po_number' => 'PO-RBAC-002',
        'source_channel' => 'VIA_IFK',
        'status' => 'submitted',
        'total_amount' => 1000,
        'created_by' => $admin->id,
    ]);

    expect($admin->can('approve', $selfApproval))->toBeFalse();
});

it('isolates records by facility scope', function () {
    $pustu = userByEmail('operator.pustu@ruang-obat.test');
    $apoteker = userByEmail('apoteker.pkm@ruang-obat.test');
    $admin = userByEmail('admin@ruang-obat.test');

    $pustuFacility = Facility::query()->where('code', 'PUSTU-01')->value('id');
    $pkmFacility = Facility::query()->where('code', 'PKM-01')->value('id');

    $childRequest = StockRequest::query()->create([
        'facility_id' => $pustuFacility,
        'parent_facility_id' => $pkmFacility,
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'request_number' => 'REQ-RBAC-001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'draft',
        'created_by' => $pustu->id,
    ]);

    // OWN_CHILD: apoteker PKM boleh membaca request Pustu anak, tetapi tidak menulis.
    expect($apoteker->can('view', $childRequest))->toBeTrue()
        ->and($apoteker->can('update', $childRequest))->toBeFalse()
        ->and($pustu->can('view', $childRequest))->toBeTrue()
        ->and($admin->can('view', $childRequest))->toBeTrue();

    $otherPkmRequest = StockRequest::query()->create([
        'facility_id' => Facility::query()->where('code', 'PKM-02')->value('id'),
        'parent_facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'request_number' => 'REQ-RBAC-002',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'draft',
        'created_by' => $admin->id,
    ]);

    expect($pustu->can('view', $otherPkmRequest))->toBeFalse()
        ->and($apoteker->can('view', $otherPkmRequest))->toBeFalse();
});

it('restricts audit trail to readers', function () {
    $admin = userByEmail('admin@ruang-obat.test');
    $pustu = userByEmail('operator.pustu@ruang-obat.test');

    expect($admin->can('viewAny', AuditLog::class))->toBeTrue()
        ->and($pustu->can('viewAny', AuditLog::class))->toBeFalse();
});

it('filters listing queries with FacilityQuery', function () {
    $drugId = Drug::query()->value('id');
    $sourceId = FundSource::query()->where('code', 'DAK')->value('id');

    foreach (['PUSTU-01', 'PUSTU-02', 'DINKES-01'] as $index => $code) {
        StockLot::query()->create([
            'facility_id' => Facility::query()->where('code', $code)->value('id'),
            'drug_id' => $drugId,
            'batch_no' => 'BATCH-'.$index,
            'expired_date' => now()->addYear()->toDateString(),
            'fund_source_id' => $sourceId,
            'state' => 'AVAILABLE',
            'qty_on_hand_base' => 100,
        ]);
    }

    $pustu = userByEmail('operator.pustu@ruang-obat.test');
    $apoteker = userByEmail('apoteker.pkm@ruang-obat.test');
    $admin = userByEmail('admin@ruang-obat.test');
    $gudang = userByEmail('kepala.gudang@ruang-obat.test');

    $pustuRows = FacilityQuery::apply(StockLot::query(), $pustu)->pluck('batch_no')->all();
    $apotekerRows = FacilityQuery::apply(StockLot::query(), $apoteker)->pluck('batch_no')->all();
    $adminRows = FacilityQuery::apply(StockLot::query(), $admin)->pluck('batch_no')->all();
    $gudangRows = FacilityQuery::apply(StockLot::query(), $gudang)->pluck('batch_no')->all();

    expect($pustuRows)->toBe(['BATCH-0'])
        ->and($apotekerRows)->toBe(['BATCH-0', 'BATCH-1'])
        ->and($gudangRows)->toBe(['BATCH-2'])
        ->and($adminRows)->toHaveCount(3);
});
