<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Master obat contoh (≈40 item) diambil dari daftar Fornas FPKTP
 * (e-Fornas Kemenkes, KMK HK.01.07/MENKES/1199/2025).
 *
 * Catatan:
 * - Kode KFA (91/92/93/94) sengaja NULL: kode riil hanya tersedia via KFA Browser
 *   ber-autentikasi. Diisi saat integrasi SATUSEHAT (Fase 2).
 * - qty base = satuan terkecil yang dihitung (tablet, kapsul, botol, vial, tube, dosis).
 */
class DrugSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ($this->drugs() as $drug) {
            $minStock = $drug['min_stock_base'] ?? null;
            unset($drug['min_stock_base']);

            DB::table('drugs')->updateOrInsert(
                [
                    'generic_name' => $drug['generic_name'],
                    'strength' => $drug['strength'],
                    'dosage_form' => $drug['dosage_form'],
                ],
                $drug + [
                    'brand_name' => null,
                    'kfa_bza_code' => null,
                    'kfa_pov_code' => null,
                    'kfa_poa_code' => null,
                    'kfa_poak_code' => null,
                    'is_lasa' => false,
                    'is_high_alert' => false,
                    'is_narcotic' => false,
                    'is_vaccine' => false,
                    'near_ed_months' => 6,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $drugId = DB::table('drugs')
                ->where('generic_name', $drug['generic_name'])
                ->where('strength', $drug['strength'])
                ->where('dosage_form', $drug['dosage_form'])
                ->value('id');

            $this->seedPackagings($drugId, $drug['dosage_form'], $now);
            $this->seedFacilitySettings($drugId, $minStock, $now);
        }

        $this->seedPrices($now);
    }

    /**
     * Stok minimum per fasilitas (Database-Schema.md §3.8a). Dengan seeder ini,
     * setiap obat yang punya `min_stock_base` di data contoh diberi ambang untuk
     * semua fasilitas aktif agar dashboard "di bawah minimum" tidak kosong.
     */
    private function seedFacilitySettings(int $drugId, mixed $minStock, mixed $now): void
    {
        if ($minStock === null) {
            return;
        }

        $facilityIds = DB::table('facilities')->where('is_active', true)->pluck('id');

        foreach ($facilityIds as $facilityId) {
            DB::table('facility_drug_settings')->updateOrInsert(
                ['facility_id' => $facilityId, 'drug_id' => $drugId],
                [
                    'min_stock_base' => $minStock,
                    'max_stock_base' => null,
                    'near_ed_months' => null,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function drugs(): array
    {
        $analgesik = 'ANALGESIK, ANTIPIRETIK, ANTIINFLAMASI NON STEROID, ANTIPIRAI > ANALGESIK NON NARKOTIK';

        return [
            ['generic_name' => 'parasetamol', 'strength' => '500', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => $analgesik, 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 1000],
            ['generic_name' => 'parasetamol', 'strength' => '120', 'dosage_form' => 'SIRUP', 'ucum_unit' => 'MILIGRAM / 5 MILILITER', 'category' => $analgesik, 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 100],
            ['generic_name' => 'ibuprofen', 'strength' => '200', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => $analgesik, 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 500],
            ['generic_name' => 'asam mefenamat', 'strength' => '500', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => $analgesik, 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 500],
            ['generic_name' => 'morfin', 'strength' => '10', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANALGESIK, ANTIPIRETIK, ANTIINFLAMASI NON STEROID, ANTIPIRAI > ANALGESIK NARKOTIK', 'abc_class' => 'A', 'ven_class' => 'V', 'min_stock_base' => 50, 'is_narcotic' => true, 'is_high_alert' => true],

            ['generic_name' => 'amoksisilin', 'strength' => '500', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 800],
            ['generic_name' => 'amoksisilin', 'strength' => '125', 'dosage_form' => 'SIRUP KERING', 'ucum_unit' => 'MILIGRAM / 5 MILILITER', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 100],
            ['generic_name' => 'kotrimoksazol', 'strength' => '480', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 500],
            ['generic_name' => 'tetrasiklin', 'strength' => '250', 'dosage_form' => 'KAPSUL', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'doksisiklin', 'strength' => '100', 'dosage_form' => 'KAPSUL', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'siprofloksasin', 'strength' => '500', 'dosage_form' => 'TABLET SALUT SELAPUT', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTIBAKTERI', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'albendazol', 'strength' => '400', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTELMINTIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'mebendazol', 'strength' => '100', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'ANTIINFEKSI > ANTELMINTIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'nistatin', 'strength' => '500', 'dosage_form' => 'TABLET', 'ucum_unit' => 'INTERNASIONAL UNIT', 'category' => 'ANTIINFEKSI > ANTIFUNGI', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 100],
            ['generic_name' => 'ketokonazol', 'strength' => '2', 'dosage_form' => 'KRIM', 'ucum_unit' => 'PERSEN', 'category' => 'OBAT TOPIKAL untuk KULIT > ANTIFUNGI', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 30],

            ['generic_name' => 'metformin', 'strength' => '500', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'HORMON, OBAT ENDOKRIN LAIN dan KONTRASEPSI > ANTIDIABETES', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 600],
            ['generic_name' => 'glibenklamid', 'strength' => '5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'HORMON, OBAT ENDOKRIN LAIN dan KONTRASEPSI > ANTIDIABETES', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 300],

            ['generic_name' => 'amlodipin', 'strength' => '5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT KARDIOVASKULAR > ANTIHIPERTENSI', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 600],
            ['generic_name' => 'kaptopril', 'strength' => '12,5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT KARDIOVASKULAR > ANTIHIPERTENSI', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 400],
            ['generic_name' => 'simvastatin', 'strength' => '20', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT KARDIOVASKULAR > ANTIHIPERLIPIDEMIA', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 400],
            ['generic_name' => 'furosemid', 'strength' => '40', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT KARDIOVASKULAR > OBAT untuk GAGAL JANTUNG', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 300],

            ['generic_name' => 'omeprazol', 'strength' => '20', 'dosage_form' => 'KAPSUL', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > ANTASIDA dan ANTIULKUS', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'antasida, kombinasi aluminium hidroksida dan magnesium hidroksida', 'strength' => '200;200', 'dosage_form' => 'TABLET KUNYAH', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > ANTASIDA dan ANTIULKUS', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'ranitidin', 'strength' => '150', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > ANTASIDA dan ANTIULKUS', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'dimenhidrinat', 'strength' => '50', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > ANTIEMETIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'metoklopramid', 'strength' => '10', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > ANTIEMETIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'bisakodil', 'strength' => '5', 'dosage_form' => 'TABLET SALUT', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN CERNA > KATARTIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 100],
            ['generic_name' => 'garam oralit', 'strength' => '', 'dosage_form' => 'SERBUK', 'ucum_unit' => 'N/A', 'category' => 'OBAT untuk SALURAN CERNA > OBAT untuk DIARE', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'zinc', 'strength' => '20', 'dosage_form' => 'SIRUP', 'ucum_unit' => 'MILIGRAM / 5 MILILITER', 'category' => 'OBAT untuk SALURAN CERNA > OBAT untuk DIARE', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 100],

            ['generic_name' => 'salbutamol', 'strength' => '2', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT untuk SALURAN NAPAS > ANTIASMA', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 200],
            ['generic_name' => 'salbutamol', 'strength' => '100', 'dosage_form' => 'METERED DOSE INHALER/AEROSOL', 'ucum_unit' => 'MICROGRAM / DOSIS', 'category' => 'OBAT untuk SALURAN NAPAS > ANTIASMA', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 20],
            ['generic_name' => 'prednison', 'strength' => '5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'HORMON, OBAT ENDOKRIN LAIN dan KONTRASEPSI > KORTIKOSTEROID', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 300],
            ['generic_name' => 'deksametason', 'strength' => '5', 'dosage_form' => 'INJEKSI', 'ucum_unit' => 'MILIGRAM / MILILITER', 'category' => 'ANTIALERGI dan OBAT untuk ANAFILAKSIS', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 50, 'is_high_alert' => true],

            ['generic_name' => 'kloramfenikol', 'strength' => '0,5', 'dosage_form' => 'TETES MATA', 'ucum_unit' => 'PERSEN', 'category' => 'OBAT untuk MATA > ANTIMIKROBA', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 30],
            ['generic_name' => 'gentamisin', 'strength' => '0,3', 'dosage_form' => 'SALEP MATA', 'ucum_unit' => 'PERSEN', 'category' => 'OBAT untuk MATA > ANTIMIKROBA', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 20],
            ['generic_name' => 'betametason', 'strength' => '0,1', 'dosage_form' => 'KRIM', 'ucum_unit' => 'PERSEN', 'category' => 'OBAT TOPIKAL untuk KULIT > ANTIINFLAMASI dan ANTIPRURITIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 30, 'is_high_alert' => true],
            ['generic_name' => 'hidrokortison', 'strength' => '2,5', 'dosage_form' => 'KRIM', 'ucum_unit' => 'PERSEN', 'category' => 'OBAT TOPIKAL untuk KULIT > ANTIINFLAMASI dan ANTIPRURITIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 20],

            ['generic_name' => 'ferro sulfat', 'strength' => '300', 'dosage_form' => 'TABLET SALUT SELAPUT', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT yang MEMENGARUHI DARAH > ANTIANEMI', 'abc_class' => 'A', 'ven_class' => 'N', 'min_stock_base' => 600],
            ['generic_name' => 'asam folat', 'strength' => '5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'OBAT yang MEMENGARUHI DARAH > ANTIANEMI', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 400],

            ['generic_name' => 'diazepam', 'strength' => '2', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'PSIKOFARMAKA > ANTIANSIETAS', 'abc_class' => 'B', 'ven_class' => 'N', 'min_stock_base' => 50, 'is_high_alert' => true],
            ['generic_name' => 'haloperidol', 'strength' => '5', 'dosage_form' => 'TABLET', 'ucum_unit' => 'MILIGRAM', 'category' => 'PSIKOFARMAKA > ANTIPSIKOTIK', 'abc_class' => 'C', 'ven_class' => 'N', 'min_stock_base' => 100],

            ['generic_name' => 'vaksin BCG', 'strength' => '', 'dosage_form' => 'SERBUK INJEKSI', 'ucum_unit' => 'N/A', 'category' => 'OBAT yang MEMENGARUHI SISTEM IMUN > VAKSIN', 'abc_class' => 'A', 'ven_class' => 'V', 'min_stock_base' => 10, 'is_vaccine' => true, 'near_ed_months' => 3],
        ];
    }

    private function seedPackagings(int $drugId, string $dosageForm, mixed $now): void
    {
        $levels = match (true) {
            str_starts_with($dosageForm, 'TABLET'), $dosageForm === 'KAPSUL' => [
                ['level' => 1, 'unit_name' => 'Strip', 'qty_in_base' => 10, 'is_default_purchase' => false],
                ['level' => 2, 'unit_name' => 'Box', 'qty_in_base' => 100, 'is_default_purchase' => true],
            ],
            in_array($dosageForm, ['SIRUP', 'SIRUP KERING', 'TETES MATA', 'SALEP MATA', 'KRIM'], true) => [
                ['level' => 1, 'unit_name' => 'Botol/Tube', 'qty_in_base' => 1, 'is_default_purchase' => true],
            ],
            $dosageForm === 'SERBUK' => [
                ['level' => 1, 'unit_name' => 'Sachet', 'qty_in_base' => 1, 'is_default_purchase' => false],
                ['level' => 2, 'unit_name' => 'Box', 'qty_in_base' => 30, 'is_default_purchase' => true],
            ],
            $dosageForm === 'SERBUK INJEKSI' => [
                ['level' => 1, 'unit_name' => 'Vial', 'qty_in_base' => 1, 'is_default_purchase' => true],
            ],
            $dosageForm === 'INJEKSI' => [
                ['level' => 1, 'unit_name' => 'Ampul', 'qty_in_base' => 1, 'is_default_purchase' => false],
                ['level' => 2, 'unit_name' => 'Box', 'qty_in_base' => 10, 'is_default_purchase' => true],
            ],
            default => [
                ['level' => 1, 'unit_name' => 'Unit', 'qty_in_base' => 1, 'is_default_purchase' => true],
            ],
        };

        foreach ($levels as $level) {
            DB::table('drug_packagings')->updateOrInsert(
                ['drug_id' => $drugId, 'level' => $level['level'], 'unit_name' => $level['unit_name']],
                $level + ['drug_id' => $drugId, 'parent_id' => null, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    /**
     * Harga contoh per sumber dana APBD_I. Harga riil menunggu konfirmasi Dinkes/e-Katalog.
     */
    private function seedPrices(mixed $now): void
    {
        $fundSourceId = DB::table('fund_sources')->where('code', 'APBD_I')->value('id');

        if ($fundSourceId === null) {
            return;
        }

        $prices = [
            'parasetamol|500|TABLET' => 120,
            'amoksisilin|500|TABLET' => 600,
            'ibuprofen|200|TABLET' => 200,
            'metformin|500|TABLET' => 150,
            'amlodipin|5|TABLET' => 180,
            'omeprazol|20|KAPSUL' => 400,
            'garam oralit||SERBUK' => 2500,
            'deksametason|5|INJEKSI' => 3500,
        ];

        foreach ($prices as $key => $price) {
            [$generic, $strength, $form] = explode('|', $key);

            $drugId = DB::table('drugs')
                ->where('generic_name', $generic)
                ->where('strength', $strength)
                ->where('dosage_form', $form)
                ->value('id');

            if ($drugId === null) {
                continue;
            }

            DB::table('drug_prices')->updateOrInsert(
                ['drug_id' => $drugId, 'fund_source_id' => $fundSourceId, 'valid_from' => now()->startOfYear()->toDateString()],
                ['price' => $price, 'valid_to' => null, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }
}
