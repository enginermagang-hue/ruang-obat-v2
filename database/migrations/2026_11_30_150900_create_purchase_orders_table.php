<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('po_number', 50);
            $table->string('external_sp_no', 100)->nullable();
            $table->string('dpa_ref', 100)->nullable();
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('rko_id')->nullable()
                ->constrained('rkos')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('source_channel', 16);
            $table->string('status', 16)->default('draft');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'po_number'], 'purchase_orders_facility_number_unique');
            $table->index(['facility_id', 'status']);
            $table->index('fund_source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
