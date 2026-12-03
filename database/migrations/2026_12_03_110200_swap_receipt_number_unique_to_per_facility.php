<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor penerimaan unik per fasilitas (Database-Schema.md §4.3), bukan global.
 * Format nomor sudah memuat kode fasilitas sehingga tetap unik global; constraint
 * kini mencerminkan cakupan sebenarnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->unique(['facility_id', 'receipt_number'], 'receipts_facility_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique('receipts_facility_number_unique');
            $table->unique('receipt_number');
        });
    }
};
