<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pagu anggaran contoh per (fasilitas × sumber dana) tahun berjalan.
 * Angka fiktif — menunggu konfirmasi DPA/DPA-SKPD (ROADMAP §4).
 */
class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $year = (int) $now->year;

        $allocations = [
            ['facility' => 'DINKES-01', 'source' => 'APBD_I', 'pagu' => 750000000.00],
            ['facility' => 'DINKES-01', 'source' => 'APBD_II', 'pagu' => 500000000.00],
            ['facility' => 'DINKES-01', 'source' => 'DAK', 'pagu' => 1200000000.00],
            ['facility' => 'RS-01', 'source' => 'BLUD_RS', 'pagu' => 900000000.00],
            ['facility' => 'RS-01', 'source' => 'DAK', 'pagu' => 300000000.00],
            ['facility' => 'PKM-01', 'source' => 'BOK', 'pagu' => 120000000.00],
            ['facility' => 'PKM-01', 'source' => 'DAK', 'pagu' => 80000000.00],
            ['facility' => 'PKM-02', 'source' => 'BLUD_PKM', 'pagu' => 150000000.00],
            ['facility' => 'PKM-02', 'source' => 'BOK', 'pagu' => 100000000.00],
        ];

        foreach ($allocations as $allocation) {
            $facilityId = DB::table('facilities')->where('code', $allocation['facility'])->value('id');
            $fundSourceId = DB::table('fund_sources')->where('code', $allocation['source'])->value('id');

            if ($facilityId === null || $fundSourceId === null) {
                continue;
            }

            DB::table('budgets')->updateOrInsert(
                ['year' => $year, 'fund_source_id' => $fundSourceId, 'facility_id' => $facilityId],
                [
                    'pagu' => $allocation['pagu'],
                    'committed' => 0,
                    'actual' => 0,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
