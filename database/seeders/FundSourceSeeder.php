<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sumber dana mengikuti PRD: VIA_IFK (barang disalurkan lewat IFK Dinas) vs SELF_MANAGED.
 * RKO tetap wajib via Dinas untuk semua tipe; SELF_MANAGED hanya memblok permintaan ke IFK.
 */
class FundSourceSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $sources = [
            ['code' => 'APBD_I', 'name' => 'APBD Provinsi', 'tipe_penyaluran' => 'VIA_IFK', 'owner_type' => 'DINKES'],
            ['code' => 'APBD_II', 'name' => 'APBD Kabupaten/Kota', 'tipe_penyaluran' => 'VIA_IFK', 'owner_type' => 'DINKES'],
            ['code' => 'DAK', 'name' => 'DAK Fisik/BOK Non-Fisik', 'tipe_penyaluran' => 'VIA_IFK', 'owner_type' => 'DINKES'],
            ['code' => 'BOK', 'name' => 'Bantuan Operasional Kesehatan', 'tipe_penyaluran' => 'VIA_IFK', 'owner_type' => 'PKM'],
            ['code' => 'BLUD_PKM', 'name' => 'BLUD Puskesmas', 'tipe_penyaluran' => 'SELF_MANAGED', 'owner_type' => 'PKM'],
            ['code' => 'BLUD_RS', 'name' => 'BLUD Rumah Sakit', 'tipe_penyaluran' => 'SELF_MANAGED', 'owner_type' => 'RS'],
            ['code' => 'JKN', 'name' => 'Klaim JKN/BPJS', 'tipe_penyaluran' => 'SELF_MANAGED', 'owner_type' => 'DINKES'],
        ];

        foreach ($sources as $source) {
            DB::table('fund_sources')->updateOrInsert(
                ['code' => $source['code']],
                [
                    'name' => $source['name'],
                    'tipe_penyaluran' => $source['tipe_penyaluran'],
                    'owner_type' => $source['owner_type'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
