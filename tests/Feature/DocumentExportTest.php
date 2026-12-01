<?php

use App\Models\Bast;
use App\Models\Distribution;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\Rko;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function exportUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function exportFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function exportDrug(): Drug
{
    return Drug::query()->firstOrFail();
}

function exportFundSource(): int
{
    return (int) FundSource::query()->where('code', 'DAK')->value('id');
}

function exportPurchaseOrder(): PurchaseOrder
{
    $order = PurchaseOrder::query()->create([
        'facility_id' => exportFacility('PKM-01'),
        'fund_source_id' => exportFundSource(),
        'supplier_id' => (int) Supplier::query()->value('id'),
        'po_number' => 'PO-EXPORT-0001',
        'source_channel' => 'VIA_IFK',
        'status' => 'draft',
        'total_amount' => 1000,
        'created_by' => exportUser('apoteker.pkm@ruang-obat.test')->id,
    ]);

    $order->items()->create([
        'drug_id' => exportDrug()->id,
        'qty_pack' => 1,
        'qty_base' => 10,
        'unit_price' => 100,
        'subtotal' => 1000,
    ]);

    return $order;
}

function exportDistribution(): Distribution
{
    $distribution = Distribution::query()->create([
        'from_facility_id' => exportFacility('PKM-01'),
        'to_facility_id' => exportFacility('PUSTU-01'),
        'sbbk_number' => 'SBBK-EXPORT-0001',
        'fund_source_id' => exportFundSource(),
        'status' => 'in_transit',
        'issued_by' => exportUser('apoteker.pkm@ruang-obat.test')->id,
        'issued_at' => now(),
        'total_value' => 1000,
    ]);

    $distribution->items()->create([
        'drug_id' => exportDrug()->id,
        'batch_no' => 'EXPORT-BATCH',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => exportFundSource(),
        'qty_issued_base' => 10,
        'unit_cost' => 100,
    ]);

    return $distribution;
}

it('exports purchase orders as pdf and xlsx', function () {
    $order = exportPurchaseOrder();

    $this->actingAs(exportUser('apoteker.pkm@ruang-obat.test'));

    $this->get("/purchase-order/{$order->id}/pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->get("/purchase-order/{$order->id}/xlsx")
        ->assertOk()
        ->assertDownload();
});

it('exports sbbk and bast documents', function () {
    $distribution = exportDistribution();
    $distribution->items()->firstOrFail()->forceFill(['qty_received_base' => 8])->save();

    $bast = Bast::query()->create([
        'distribution_id' => $distribution->id,
        'bast_number' => 'BAST-EXPORT-0001',
        'received_by' => exportUser('operator.pustu@ruang-obat.test')->id,
        'received_at' => now(),
    ]);

    $this->actingAs(exportUser('apoteker.pkm@ruang-obat.test'));

    $this->get("/distribusi/{$distribution->id}/pdf")->assertOk();
    $this->get("/distribusi/{$distribution->id}/xlsx")->assertOk()->assertDownload();

    $this->actingAs(exportUser('operator.pustu@ruang-obat.test'));

    $this->get("/bast/{$bast->id}/pdf")->assertOk();
    $this->get("/bast/{$bast->id}/xlsx")->assertOk()->assertDownload();
});

it('exports lplpo and rko documents', function () {
    $report = LplpoReport::query()->create([
        'facility_id' => exportFacility('PUSTU-01'),
        'period_month' => now()->startOfMonth()->toDateString(),
        'period_type' => 'MONTHLY',
        'status' => 'approved',
        'generated_by' => exportUser('operator.pustu@ruang-obat.test')->id,
    ]);

    $report->lines()->create([
        'drug_id' => exportDrug()->id,
        'stock_start_base' => 10,
        'received_base' => 5,
        'provision_base' => 15,
        'usage_base' => 2,
        'stock_end_base' => 13,
        'stock_optimum_base' => 4,
        'requested_base' => 3,
        'granted_base' => 3,
        'per_fund_json' => [],
    ]);

    $rko = Rko::query()->create([
        'facility_id' => exportFacility('PKM-01'),
        'year' => (int) now()->year,
        'source_channel' => 'VIA_IFK',
        'status' => 'draft',
        'created_by' => exportUser('apoteker.pkm@ruang-obat.test')->id,
    ]);

    $rko->lines()->create([
        'drug_id' => exportDrug()->id,
        'avg_usage_12m' => 10,
        'buffer_pct' => 20,
        'lead_time_months' => 1,
        'stock_end_base' => 5,
        'need_base' => 17,
    ]);

    $this->actingAs(exportUser('apoteker.pkm@ruang-obat.test'));

    $this->get("/lplpo/{$report->id}/pdf")->assertOk();
    $this->get("/lplpo/{$report->id}/xlsx")->assertOk()->assertDownload();
    $this->get("/rko/{$rko->id}/pdf")->assertOk();
    $this->get("/rko/{$rko->id}/xlsx")->assertOk()->assertDownload();
});

it('exports stock opname documents', function () {
    $lot = StockLot::query()->create([
        'facility_id' => exportFacility('PUSTU-01'),
        'drug_id' => exportDrug()->id,
        'batch_no' => 'OPNAME-EXPORT',
        'expired_date' => now()->addYear()->toDateString(),
        'fund_source_id' => exportFundSource(),
        'state' => 'AVAILABLE',
        'qty_on_hand_base' => 10,
        'unit_cost' => 100,
    ]);

    $opname = StockOpname::query()->create([
        'facility_id' => exportFacility('PUSTU-01'),
        'period' => now()->startOfMonth()->toDateString(),
        'status' => 'approved',
        'reason_required' => true,
        'created_by' => exportUser('operator.pustu@ruang-obat.test')->id,
    ]);

    $opname->lines()->create([
        'stock_lot_id' => $lot->id,
        'system_qty_base' => 10,
        'physical_qty_base' => 9,
        'diff_base' => -1,
        'reason' => 'Susut',
    ]);

    $this->actingAs(exportUser('operator.pustu@ruang-obat.test'));

    $this->get("/opname/{$opname->id}/pdf")->assertOk();
    $this->get("/opname/{$opname->id}/xlsx")->assertOk()->assertDownload();
});

it('forbids exporting documents from another facility', function () {
    $order = exportPurchaseOrder();

    $this->actingAs(exportUser('apoteker.rs@ruang-obat.test'));

    $this->get("/purchase-order/{$order->id}/pdf")->assertForbidden();
    $this->get("/purchase-order/{$order->id}/xlsx")->assertForbidden();
});
