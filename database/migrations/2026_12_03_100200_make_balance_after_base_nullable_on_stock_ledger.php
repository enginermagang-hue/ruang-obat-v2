<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `balance_after_base` NULL untuk baris in-transit awal (Database-Schema.md §5.2, §12.13):
 * baris ledger dengan `stock_lot_id` NULL tidak punya saldo lot, jadi tidak ikut rekonsiliasi.
 * Index lot diperluas `+id` agar urutan ledger per lot deterministik (§5.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ledger', function (Blueprint $table) {
            $table->decimal('balance_after_base', 18, 4)->nullable()->change();
            $table->dropIndex('stock_ledger_lot_created_index');
            $table->index(['stock_lot_id', 'created_at', 'id'], 'stock_ledger_lot_created_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('stock_ledger', function (Blueprint $table) {
            $table->dropIndex('stock_ledger_lot_created_id_index');
            $table->index(['stock_lot_id', 'created_at'], 'stock_ledger_lot_created_index');
            $table->decimal('balance_after_base', 18, 4)->nullable(false)->change();
        });
    }
};
