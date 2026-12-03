<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `facility_id` + `created_by` pada header distribusi & BAST (Database-Schema.md §1, §5.1 pengganti).
 * - `distributions.facility_id` = `from_facility_id` (untuk filter RBAC seragam).
 * - `bast.facility_id` diambil dari `distributions.from_facility_id`.
 * `created_by` memungkinkan SoD pembuat ≠ penyetuju di header.
 * Ditambahkan nullable lalu di-backfill, agar migrasi aman di DB berisi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distributions', function (Blueprint $table) {
            $table->foreignId('facility_id')->nullable()->after('id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->after('issued_at')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['facility_id', 'status'], 'distributions_facility_status_index');
        });

        DB::table('distributions')->update([
            'facility_id' => DB::raw('from_facility_id'),
            'created_by' => DB::raw('issued_by'),
        ]);

        Schema::table('bast', function (Blueprint $table) {
            $table->foreignId('facility_id')->nullable()->after('id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->after('notes')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['facility_id'], 'bast_facility_index');
        });

        DB::statement('UPDATE bast SET facility_id = (SELECT from_facility_id FROM distributions WHERE distributions.id = bast.distribution_id)');
        DB::table('bast')->update(['created_by' => DB::raw('received_by')]);
    }

    public function down(): void
    {
        Schema::table('bast', function (Blueprint $table) {
            $table->dropIndex('bast_facility_index');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('facility_id');
        });

        Schema::table('distributions', function (Blueprint $table) {
            $table->dropIndex('distributions_facility_status_index');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('facility_id');
        });
    }
};
