<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Role & permission selalu dijalankan (dibutuhkan semua environment).
     * Data master contoh hanya untuk local/testing agar tidak mencemari produksi.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (app()->isProduction()) {
            return;
        }

        $this->call([
            FacilitySeeder::class,
            FundSourceSeeder::class,
            SupplierSeeder::class,
            DrugSeeder::class,
            BudgetSeeder::class,
            DocumentSequenceSeeder::class,
            UserSeeder::class,
        ]);
    }
}
