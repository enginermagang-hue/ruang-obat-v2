<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu opname per fasilitas per periode (Database-Schema.md §5.4).
 * Mencegah dua dokumen opname untuk bulan yang sama yang membuat saldo ambigu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->unique(['facility_id', 'period'], 'stock_opnames_facility_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropUnique('stock_opnames_facility_period_unique');
        });
    }
};
