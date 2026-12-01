<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RKO: simpan pembuat agar SoD pembuat ≠ verifikator dapat ditegakkan dan
 * ditampilkan di halaman detail (BR-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rkos', function (Blueprint $table): void {
            $table->unsignedBigInteger('created_by')->nullable()->after('rejection_note');
            $table->index(['facility_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::table('rkos', function (Blueprint $table): void {
            $table->dropIndex(['facility_id', 'created_by']);
            $table->dropColumn('created_by');
        });
    }
};
