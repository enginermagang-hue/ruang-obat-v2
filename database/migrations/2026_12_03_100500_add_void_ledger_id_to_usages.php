<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan ID ledger `USAGE_VOID` pada dokumen pemakaian (Database-Schema.md §7.1)
 * agar jejak pembalik bisa ditelusuri langsung dari baris pemakaian.
 * Ledger bersifat append-only → FK memakai RESTRICT, bukan CASCADE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usages', function (Blueprint $table) {
            $table->foreignId('void_ledger_id')->nullable()->after('void_reason')
                ->constrained('stock_ledger')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('usages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('void_ledger_id');
        });
    }
};
