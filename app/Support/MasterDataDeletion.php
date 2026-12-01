<?php

namespace App\Support;

use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

/**
 * Penjaga hapus master data.
 *
 * Record master hanya boleh dihapus bila belum direferensikan transaksi.
 * Bila sudah dipakai, admin diminta menonaktifkan (is_active = false) agar
 * riwayat dokumen, ledger, dan laporan tetap utuh (FR-07, Database-Schema 12).
 */
final class MasterDataDeletion
{
    /**
     * @var array<int, string>
     */
    private const DRUG_TABLES = [
        'stock_lots',
        'stock_ledger',
        'purchase_order_items',
        'receipt_items',
        'stock_request_items',
        'distribution_items',
        'stock_opname_lines',
        'stock_in_transit',
        'usages',
        'lplpo_lines',
        'rko_lines',
        'pustu_draft_needs',
        'forecast_datasets',
        'forecast_models',
        'forecast_runs',
    ];

    /**
     * @var array<int, string>
     */
    private const SUPPLIER_TABLES = [
        'purchase_orders',
        'receipts',
        'returns',
    ];

    /**
     * @var array<int, string>
     */
    private const FACILITY_TABLES = [
        'budgets',
        'rkos',
        'purchase_orders',
        'receipts',
        'stock_lots',
        'stock_ledger',
        'stock_opnames',
        'stock_requests',
        'usages',
        'lplpo_reports',
        'forecast_datasets',
        'forecast_models',
        'forecast_runs',
        'pustu_draft_needs',
        'quarantine_lots',
        'returns',
        'destructions',
        'audit_logs',
        'document_sequences',
    ];

    /**
     * @var array<int, string>
     */
    private const FUND_SOURCE_TABLES = [
        'budgets',
        'drug_prices',
        'stock_lots',
        'stock_ledger',
        'purchase_orders',
        'receipts',
        'stock_requests',
        'distributions',
        'distribution_items',
        'stock_in_transit',
        'usages',
    ];

    public static function drugIsUsed(Drug $drug): bool
    {
        return self::referenced('drug_id', (int) $drug->getKey(), self::DRUG_TABLES);
    }

    public static function supplierIsUsed(Supplier $supplier): bool
    {
        return self::referenced('supplier_id', (int) $supplier->getKey(), self::SUPPLIER_TABLES);
    }

    public static function fundSourceIsUsed(FundSource $fundSource): bool
    {
        return self::referenced('fund_source_id', (int) $fundSource->getKey(), self::FUND_SOURCE_TABLES);
    }

    public static function facilityIsUsed(Facility $facility): bool
    {
        $id = (int) $facility->getKey();

        if ($facility->children()->exists() || $facility->users()->exists()) {
            return true;
        }

        if (self::referenced('facility_id', $id, self::FACILITY_TABLES)) {
            return true;
        }

        foreach (['distributions', 'stock_in_transit'] as $table) {
            $used = DB::table($table)
                ->where('from_facility_id', $id)
                ->orWhere('to_facility_id', $id)
                ->exists();

            if ($used) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $tables
     */
    private static function referenced(string $column, int $id, array $tables): bool
    {
        foreach ($tables as $table) {
            if (DB::table($table)->where($column, $id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
