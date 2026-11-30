<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('stock_lot_id')
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()
                ->constrained('suppliers')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('ttrb_no', 50);
            $table->string('rma_no', 50)->nullable();
            $table->decimal('qty_base', 18, 4);
            $table->string('status', 16)->default('draft');
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
            $table->index('ttrb_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
