<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Hierarki fasilitas: Dinkes (root) → RS + 2 Puskesmas Induk → 2 Pustu per Puskesmas.
 * Kode mengikuti pola Satker sederhana, bukan kode riil (diisi saat verifikasi pihak ketiga).
 */
class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $facilities = [
            ['code' => 'DINKES-01', 'name' => 'Dinas Kesehatan Kabupaten Contoh', 'type' => 'DINKES', 'parent' => null, 'is_blud' => false],
            ['code' => 'RS-01', 'name' => 'RSUD Contoh', 'type' => 'RS', 'parent' => 'DINKES-01', 'is_blud' => true],
            ['code' => 'PKM-01', 'name' => 'Puskesmas Sehat I', 'type' => 'PKM', 'parent' => 'DINKES-01', 'is_blud' => false],
            ['code' => 'PKM-02', 'name' => 'Puskesmas Sehat II', 'type' => 'PKM', 'parent' => 'DINKES-01', 'is_blud' => true],
            ['code' => 'PUSTU-01', 'name' => 'Pustu Sehat I A', 'type' => 'PUSTU', 'parent' => 'PKM-01', 'is_blud' => false],
            ['code' => 'PUSTU-02', 'name' => 'Pustu Sehat I B', 'type' => 'PUSTU', 'parent' => 'PKM-01', 'is_blud' => false],
            ['code' => 'PUSTU-03', 'name' => 'Pustu Sehat II A', 'type' => 'PUSTU', 'parent' => 'PKM-02', 'is_blud' => false],
            ['code' => 'PUSTU-04', 'name' => 'Pustu Sehat II B', 'type' => 'PUSTU', 'parent' => 'PKM-02', 'is_blud' => false],
        ];

        $ids = [];

        foreach ($facilities as $facility) {
            $parentId = $facility['parent'] === null ? null : ($ids[$facility['parent']] ?? null);

            DB::table('facilities')->updateOrInsert(
                ['code' => $facility['code']],
                [
                    'name' => $facility['name'],
                    'type' => $facility['type'],
                    'parent_id' => $parentId,
                    'is_blud' => $facility['is_blud'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $ids[$facility['code']] = DB::table('facilities')->where('code', $facility['code'])->value('id');
        }
    }
}
