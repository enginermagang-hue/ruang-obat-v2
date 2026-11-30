<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Supplier/PBF contoh. Nomor izin fiktif — wajib diganti data riil saat verifikasi.
 */
class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $suppliers = [
            [
                'name' => 'PT PBF Contoh Sejahtera',
                'pbf_license_no' => 'PBF-FIKTIF-001',
                'cdob_cert_no' => 'CDOB-FIKTIF-001',
                'address' => 'Jl. Contoh No. 1, Kabupaten Contoh',
                'phone' => '0700-000001',
                'email' => 'pbf.contoh@ruang-obat.test',
            ],
            [
                'name' => 'PT Distribusi Farmasi Contoh',
                'pbf_license_no' => 'PBF-FIKTIF-002',
                'cdob_cert_no' => 'CDOB-FIKTIF-002',
                'address' => 'Jl. Contoh No. 2, Kabupaten Contoh',
                'phone' => '0700-000002',
                'email' => 'distribusi.contoh@ruang-obat.test',
            ],
        ];

        foreach ($suppliers as $supplier) {
            DB::table('suppliers')->updateOrInsert(
                ['name' => $supplier['name']],
                $supplier + ['is_active' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }
}
