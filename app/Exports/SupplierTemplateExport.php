<?php

namespace App\Exports;

use App\Services\Export\SupplierExportData;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template impor supplier: sheet data kosong ber-header + sheet petunjuk.
 */
final class SupplierTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        $headings = (new SupplierExportData)->headings();

        return [
            new SupplierSheetExport([], $headings, __('master.suppliers.import.data_sheet'), ['B', 'C']),
            new SupplierSheetExport(
                $this->guideRows(),
                [
                    __('master.suppliers.import.guide_column'),
                    __('master.suppliers.import.guide_required'),
                    __('master.suppliers.import.guide_description'),
                ],
                __('master.suppliers.import.guide_sheet'),
            ),
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function guideRows(): array
    {
        return [
            [
                __('master.suppliers.form.name'),
                __('master.suppliers.import.required_yes'),
                __('master.suppliers.import.guide_name'),
            ],
            [
                __('master.suppliers.form.pbf_license'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_pbf_license'),
            ],
            [
                __('master.suppliers.form.cdob_cert'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_cdob_cert'),
            ],
            [
                __('master.suppliers.form.address'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_address'),
            ],
            [
                __('master.suppliers.form.phone'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_phone'),
            ],
            [
                __('master.suppliers.form.email'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_email'),
            ],
            [
                __('master.suppliers.form.active'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_active'),
            ],
            [
                __('master.suppliers.import.guide_general_label'),
                __('master.suppliers.import.required_no'),
                __('master.suppliers.import.guide_general'),
            ],
        ];
    }
}
