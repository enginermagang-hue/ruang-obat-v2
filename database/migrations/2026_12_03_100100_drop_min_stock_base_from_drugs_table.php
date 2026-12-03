<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `drugs.min_stock_base` digantikan `facility_drug_settings` (Database-Schema.md §3.8).
 * Nilai lama hanya dipakai sebagai default seed; tidak dibawa karena bersifat global.
 * `down()` mengembalikan kolom agar rollback tidak kehilangan bentuk tabel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            $table->dropColumn('min_stock_base');
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            $table->decimal('min_stock_base', 18, 4)->default(0)->after('is_vaccine');
        });
    }
};
