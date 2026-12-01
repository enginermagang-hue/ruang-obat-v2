<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * User dev/staging. Email memakai domain *.test agar tidak bentrok whitelist produksi.
 * Password diambil dari SEED_USER_PASSWORD (default hanya untuk lokal).
 */
class UserSeeder extends Seeder
{
    /**
     * Facility scope per role (kolom model_has_roles.facility_scope, PRD §4.1).
     *
     * @var array<string, string>
     */
    private const ROLE_SCOPE = [
        'admin_dinas' => 'ALL',
        'kepala_gudang' => 'IFK',
        'petugas_gudang' => 'OWN',
        'apoteker_pj' => 'OWN_CHILD',
        'pembuat_po' => 'OWN',
        'penyetuju_po' => 'OWN_CHILD',
        'operator_pkm' => 'OWN',
        'operator_pustu' => 'OWN',
    ];

    public function run(): void
    {
        $now = now();
        $password = Hash::make((string) config('seeding.user_password'));

        $users = [
            ['name' => 'Admin Dinas', 'email' => 'admin@ruang-obat.test', 'facility' => 'DINKES-01', 'role' => 'admin_dinas', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Kepala Gudang IFK', 'email' => 'kepala.gudang@ruang-obat.test', 'facility' => 'DINKES-01', 'role' => 'kepala_gudang', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Apoteker PJ Puskesmas', 'email' => 'apoteker.pkm@ruang-obat.test', 'facility' => 'PKM-01', 'role' => 'apoteker_pj', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Pembuat PO Dinas', 'email' => 'pembuat.po@ruang-obat.test', 'facility' => 'DINKES-01', 'role' => 'pembuat_po', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Penyetuju PO Dinas', 'email' => 'penyetuju.po@ruang-obat.test', 'facility' => 'DINKES-01', 'role' => 'penyetuju_po', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Petugas Gudang IFK', 'email' => 'petugas.gudang@ruang-obat.test', 'facility' => 'DINKES-01', 'role' => 'petugas_gudang', 'risk_role' => 'OPERATOR'],
            ['name' => 'Penyetuju PO Rumah Sakit', 'email' => 'kepala.rs@ruang-obat.test', 'facility' => 'RS-01', 'role' => 'penyetuju_po', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Apoteker RS', 'email' => 'apoteker.rs@ruang-obat.test', 'facility' => 'RS-01', 'role' => 'apoteker_pj', 'risk_role' => 'SENSITIVE'],
            ['name' => 'Petugas Penerimaan RS', 'email' => 'petugas.penerimaan.rs@ruang-obat.test', 'facility' => 'RS-01', 'role' => 'petugas_gudang', 'risk_role' => 'OPERATOR'],
            ['name' => 'Operator Puskesmas', 'email' => 'operator.pkm@ruang-obat.test', 'facility' => 'PKM-01', 'role' => 'operator_pkm', 'risk_role' => 'OPERATOR'],
            ['name' => 'Operator Pustu', 'email' => 'operator.pustu@ruang-obat.test', 'facility' => 'PUSTU-01', 'role' => 'operator_pustu', 'risk_role' => 'OPERATOR'],
        ];

        foreach ($users as $user) {
            $facilityId = DB::table('facilities')->where('code', $user['facility'])->value('id');

            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'facility_id' => $facilityId,
                    'password' => $password,
                    'email_verified_at' => $now,
                    'is_whitelisted' => true,
                    'status' => 'active',
                    'risk_role' => $user['risk_role'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $userId = DB::table('users')->where('email', $user['email'])->value('id');
            $roleId = DB::table('roles')->where('name', $user['role'])->where('guard_name', 'web')->value('id');

            if ($userId === null || $roleId === null) {
                continue;
            }

            DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->where('model_id', $userId)
                ->delete();

            DB::table('model_has_roles')->insert([
                'role_id' => $roleId,
                'model_type' => User::class,
                'model_id' => $userId,
                'facility_scope' => self::ROLE_SCOPE[$user['role']],
            ]);
        }

        if (isset($this->command)) {
            $this->command->warn('Seeder user memakai password dari SEED_USER_PASSWORD (default: password). Jangan dipakai di produksi.');
        }
    }
}
