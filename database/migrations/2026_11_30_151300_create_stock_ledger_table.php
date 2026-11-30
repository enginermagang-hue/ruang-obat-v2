<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('stock_lot_id')->nullable()
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('batch_no', 64);
            $table->date('expired_date');
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('doc_type', 32);
            $table->unsignedBigInteger('doc_id');
            $table->string('doc_number', 50);
            $table->decimal('qty_in_base', 18, 4)->default(0);
            $table->decimal('qty_out_base', 18, 4)->default(0);
            $table->decimal('balance_after_base', 18, 4);
            $table->text('reason')->nullable();
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['facility_id', 'drug_id', 'created_at'], 'stock_ledger_facility_drug_created_index');
            $table->index(['doc_type', 'doc_id'], 'stock_ledger_doc_index');
            $table->index(['stock_lot_id', 'created_at'], 'stock_ledger_lot_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ledger');
    }
};
