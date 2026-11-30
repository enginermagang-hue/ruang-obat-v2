<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()
                ->constrained('purchase_orders')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('receipt_number', 50)->unique();
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('invoice_no', 100)->nullable();
            $table->date('received_at');
            $table->string('status', 16)->default('draft');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
            $table->index('purchase_order_id');
        });

        Schema::create('receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')
                ->constrained('receipts')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('po_item_id')->nullable()
                ->constrained('purchase_order_items')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('batch_no', 64);
            $table->date('expired_date');
            $table->decimal('qty_pack', 18, 4)->default(0);
            $table->decimal('qty_base', 18, 4)->default(0);
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->string('condition', 16)->default('good');
            $table->timestamps();

            $table->index(['drug_id', 'batch_no', 'expired_date'], 'receipt_items_drug_batch_ed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_items');
        Schema::dropIfExists('receipts');
    }
};
