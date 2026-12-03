<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga obat: satu harga per (obat, sumber dana, tanggal mulai) (Database-Schema.md §3.10)
 * + CHECK `valid_to > valid_from` (MySQL/MariaDB saja; SQLite ditegakkan aplikasi).
 * Anti-overlap periode adalah aturan service (interval tidak bisa di-CHECK portabel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drug_prices', function (Blueprint $table) {
            $table->unique(['drug_id', 'fund_source_id', 'valid_from'], 'drug_prices_drug_source_valid_unique');
        });

        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE drug_prices ADD CONSTRAINT drug_prices_valid_period_ck CHECK (valid_to IS NULL OR valid_to > valid_from)');
        }
    }

    public function down(): void
    {
        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE drug_prices DROP CHECK drug_prices_valid_period_ck');
        }

        Schema::table('drug_prices', function (Blueprint $table) {
            $table->dropUnique('drug_prices_drug_source_valid_unique');
        });
    }

    private function supportsCheckConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
