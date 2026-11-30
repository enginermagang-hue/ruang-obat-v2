<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Baris awal penomoran dokumen per fasilitas per tahun (Database-Schema §10.2).
 * Nomor dibuat transaksional di service; seeder hanya menyiapkan counter 0.
 */
class DocumentSequenceSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private const DOC_TYPES = ['PO', 'SP', 'SBBK', 'BAST', 'LPLPO', 'RKO', 'OPNAME', 'RETUR', 'MUSNAH'];

    public function run(): void
    {
        $now = now();
        $year = (int) $now->year;

        $facilityIds = DB::table('facilities')->where('is_active', true)->pluck('id');

        foreach ($facilityIds as $facilityId) {
            foreach (self::DOC_TYPES as $docType) {
                DB::table('document_sequences')->updateOrInsert(
                    ['facility_id' => $facilityId, 'doc_type' => $docType, 'year' => $year],
                    ['last_number' => 0, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
    }
}
