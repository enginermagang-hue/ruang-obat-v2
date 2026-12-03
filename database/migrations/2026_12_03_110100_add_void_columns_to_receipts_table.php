<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Void penerimaan yang sudah diposting (Database-Schema.md §4.3):
 * tidak dihapus, tetapi dibatalkan dengan alasan; saldo dikembalikan lewat
 * ledger `RECEIPT_VOID`. Dokumen lama tetap tersimpan untuk audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->after('verified_at');
            $table->foreignId('voided_by')->nullable()->after('voided_at')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->text('void_reason')->nullable()->after('voided_by');

            $table->index(['facility_id', 'voided_at'], 'receipts_facility_voided_index');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropIndex('receipts_facility_voided_index');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });
    }
};
