<?php

namespace App\Exports;

use App\Services\Export\ArraySheetExport;
use App\Services\Export\DrugExportData;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template impor obat: sheet data kosong ber-header + sheet petunjuk.
 */
final class DrugTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        $headings = (new DrugExportData)->headings();

        return [
            new ArraySheetExport([], $headings, __('master.drugs.import.data_sheet')),
            new ArraySheetExport(
                $this->guideRows(),
                [
                    __('master.drugs.import.guide_column'),
                    __('master.drugs.import.guide_required'),
                    __('master.drugs.import.guide_description'),
                ],
                __('master.drugs.import.guide_sheet'),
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
                __('master.drugs.form.generic_name'),
                __('master.drugs.import.required_yes'),
                __('master.drugs.import.guide_generic'),
            ],
            [
                __('master.drugs.form.brand_name'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_brand'),
            ],
            [
                __('master.drugs.form.strength'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_strength'),
            ],
            [
                __('master.drugs.form.dosage_form'),
                __('master.drugs.import.required_yes'),
                __('master.drugs.import.guide_dosage_form'),
            ],
            [
                __('master.drugs.form.base_unit'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_unit'),
            ],
            [
                __('master.drugs.form.category'),
                __('master.drugs.import.required_yes'),
                __('master.drugs.import.guide_category'),
            ],
            [
                __('master.drugs.form.kfa_poak'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_kfa_poak'),
            ],
            [
                __('master.drugs.form.kfa_bza'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_kfa_bza'),
            ],
            [
                __('master.drugs.form.kfa_pov'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_kfa_pov'),
            ],
            [
                __('master.drugs.form.kfa_poa'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_kfa_poa'),
            ],
            [
                __('master.drugs.form.abc_class'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_abc'),
            ],
            [
                __('master.drugs.form.ven_class'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_ven'),
            ],
            [
                __('master.drugs.form.near_ed_months'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_near_ed'),
            ],
            [
                __('master.drugs.form.lasa'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_flag'),
            ],
            [
                __('master.drugs.form.high_alert'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_flag'),
            ],
            [
                __('master.drugs.form.narcotic'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_flag'),
            ],
            [
                __('master.drugs.form.vaccine'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_flag'),
            ],
            [
                __('master.drugs.form.active'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_active'),
            ],
            [
                __('master.drugs.import.guide_general_label'),
                __('master.drugs.import.required_no'),
                __('master.drugs.import.guide_general'),
            ],
        ];
    }
}
