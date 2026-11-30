<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nomor dokumen unik & berurutan per (fasilitas, jenis, tahun) — Database-Schema §10.2.
 * Wajib dipanggil di dalam transaksi DB.
 *
 * Kode fasilitas disertakan pada nomor agar tetap unik secara global ketika
 * beberapa fasilitas membuat jenis dokumen yang sama pada tahun yang sama
 * (mis. `SBBK-PKM01-0001/2026`), tanpa mengubah urutan per fasilitas.
 */
final class DocumentNumberGenerator
{
    public static function next(int $facilityId, string $docType, ?int $year = null): string
    {
        $year ??= (int) now()->year;

        $sequence = DB::table('document_sequences')
            ->where('facility_id', $facilityId)
            ->where('doc_type', $docType)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            DB::table('document_sequences')->insert([
                'facility_id' => $facilityId,
                'doc_type' => $docType,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $last = 0;
        } else {
            $last = (int) $sequence->last_number;
        }

        $next = $last + 1;

        DB::table('document_sequences')
            ->where('facility_id', $facilityId)
            ->where('doc_type', $docType)
            ->where('year', $year)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return sprintf('%s-%s-%04d/%d', $docType, self::facilityCode($facilityId), $next, $year);
    }

    /**
     * Kode fasilitas tanpa karakter non-alfanumerik, mis. `DINKES-01` → `DINKES01`.
     */
    private static function facilityCode(int $facilityId): string
    {
        $code = DB::table('facilities')->where('id', $facilityId)->value('code');

        if ($code === null || $code === '') {
            return (string) $facilityId;
        }

        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', (string) $code));

        return $normalized === '' ? (string) $facilityId : $normalized;
    }
}
