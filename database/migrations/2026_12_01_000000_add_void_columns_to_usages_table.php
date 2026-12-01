<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Void pemakaian (FR-21/BR-07): pemakaian tidak diedit/dihapus, tetapi bisa
 * dibatalkan dengan alasan; saldo dikembalikan ke lot asal lewat ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usages', function (Blueprint $table): void {
            $table->timestamp('voided_at')->nullable()->after('used_at');
            $table->unsignedBigInteger('voided_by')->nullable()->after('voided_at');
            $table->text('void_reason')->nullable()->after('voided_by');

            $table->index(['facility_id', 'voided_at']);
        });
    }

    public function down(): void
    {
        Schema::table('usages', function (Blueprint $table): void {
            $table->dropIndex(['facility_id', 'voided_at']);
            $table->dropColumn(['voided_at', 'voided_by', 'void_reason']);
        });
    }
};
