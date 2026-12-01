<?php

use App\Models\AuditLog;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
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

it('grants receipt permissions per the PRD matrix', function () {
    $rsFacility = (int) Facility::query()->where('code', 'RS-01')->value('id');
    $pkmFacility = (int) Facility::query()->where('code', 'PKM-01')->value('id');

    $rsInput = userByEmail('petugas.penerimaan.rs@ruang-obat.test');
    $rsVerifier = userByEmail('kepala.rs@ruang-obat.test');
    $apoteker = userByEmail('apoteker.pkm@ruang-obat.test');
    $operatorPkm = userByEmail('operator.pkm@ruang-obat.test');

    $makeReceipt = function (int $facilityId, User $creator, string $number): Receipt {
        return Receipt::query()->create([
            'facility_id' => $facilityId,
            'supplier_id' => (int) Supplier::query()->value('id'),
            'receipt_number' => $number,
            'received_at' => now()->toDateString(),
            'status' => 'draft',
            'total_amount' => 1000,
            'created_by' => $creator->id,
        ]);
    };

    $rsReceipt = $makeReceipt($rsFacility, $rsInput, 'RC-RBAC-RS-001');
    $pkmReceipt = $makeReceipt($pkmFacility, $operatorPkm, 'RC-RBAC-PKM-001');
    $ownReceipt = $makeReceipt($pkmFacility, $apoteker, 'RC-RBAC-PKM-002');

    // RS: petugas penerimaan menginput, kepala RS memverifikasi (BR-05).
    expect($rsInput->can('create', Receipt::class))->toBeTrue()
        ->and($rsInput->can('verify', $rsReceipt))->toBeFalse()
        ->and($rsVerifier->can('verify', $rsReceipt))->toBeTrue();

    // PKM: apoteker PJ menginput dan memverifikasi penerimaan user lain (SoD tetap).
    expect($apoteker->can('create', Receipt::class))->toBeTrue()
        ->and($apoteker->can('verify', $pkmReceipt))->toBeTrue()
        ->and($apoteker->can('verify', $ownReceipt))->toBeFalse()
        ->and($operatorPkm->can('create', Receipt::class))->toBeFalse();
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

it('separates draft deletion from verification by maker', function () {
    $pembuat = userByEmail('pembuat.po@ruang-obat.test');
    $penyetuju = userByEmail('penyetuju.po@ruang-obat.test');
    $petugas = userByEmail('petugas.gudang@ruang-obat.test');
    $kepala = userByEmail('kepala.gudang@ruang-obat.test');
    $pustu = userByEmail('operator.pustu@ruang-obat.test');
    $apoteker = userByEmail('apoteker.pkm@ruang-obat.test');

    $order = PurchaseOrder::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'po_number' => 'PO-RBAC-DEL-001',
        'source_channel' => 'VIA_IFK',
        'status' => 'draft',
        'total_amount' => 1000,
        'created_by' => $pembuat->id,
    ]);

    $receipt = Receipt::query()->create([
        'facility_id' => Facility::query()->where('code', 'DINKES-01')->value('id'),
        'supplier_id' => Supplier::query()->value('id'),
        'receipt_number' => 'RC-RBAC-DEL-001',
        'received_at' => now()->toDateString(),
        'status' => 'draft',
        'total_amount' => 1000,
        'created_by' => $petugas->id,
    ]);

    $request = StockRequest::query()->create([
        'facility_id' => Facility::query()->where('code', 'PUSTU-01')->value('id'),
        'parent_facility_id' => Facility::query()->where('code', 'PKM-01')->value('id'),
        'request_type' => 'ROUTINE',
        'fund_source_id' => FundSource::query()->where('code', 'DAK')->value('id'),
        'request_number' => 'REQ-RBAC-DEL-001',
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'draft',
        'created_by' => $pustu->id,
    ]);

    expect($pembuat->can('delete', $order))->toBeTrue()
        ->and($penyetuju->can('delete', $order))->toBeFalse()
        ->and($petugas->can('delete', $receipt))->toBeTrue()
        ->and($kepala->can('delete', $receipt))->toBeFalse()
        ->and($pustu->can('delete', $request))->toBeTrue()
        ->and($apoteker->can('delete', $request))->toBeFalse();
});

it('grants incoming request approval to the warehouse chief and puskesmas pharmacist', function () {
    expect(userByEmail('kepala.gudang@ruang-obat.test')->hasPermissionTo('stock_request.approve'))->toBeTrue()
        ->and(userByEmail('apoteker.pkm@ruang-obat.test')->hasPermissionTo('stock_request.approve'))->toBeTrue()
        ->and(userByEmail('petugas.gudang@ruang-obat.test')->hasPermissionTo('stock_request.approve'))->toBeFalse()
        ->and(userByEmail('operator.pustu@ruang-obat.test')->hasPermissionTo('stock_request.approve'))->toBeFalse();
});

it('grants void to supervisors and draft deletion to opname makers', function () {
    expect(userByEmail('kepala.gudang@ruang-obat.test')->hasPermissionTo('usage.void'))->toBeTrue()
        ->and(userByEmail('apoteker.pkm@ruang-obat.test')->hasPermissionTo('usage.void'))->toBeTrue()
        ->and(userByEmail('operator.pustu@ruang-obat.test')->hasPermissionTo('usage.void'))->toBeFalse()
        ->and(userByEmail('operator.pustu@ruang-obat.test')->hasPermissionTo('opname.delete'))->toBeTrue()
        ->and(userByEmail('admin@ruang-obat.test')->hasPermissionTo('opname.delete'))->toBeFalse();
});

it('grants forecast read to the pustu according to the matrix', function () {
    expect(userByEmail('operator.pustu@ruang-obat.test')->hasPermissionTo('forecast.read'))->toBeTrue()
        ->and(userByEmail('operator.pustu@ruang-obat.test')->hasPermissionTo('forecast.train'))->toBeFalse();
});
