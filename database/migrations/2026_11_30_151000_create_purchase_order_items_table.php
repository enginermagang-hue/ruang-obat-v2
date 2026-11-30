<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('packaging_id')->nullable()
                ->constrained('drug_packagings')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_pack', 18, 4)->default(0);
            $table->decimal('qty_base', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('received_base', 18, 4)->default(0);
            $table->timestamps();

            $table->unique(['purchase_order_id', 'drug_id', 'packaging_id'], 'po_items_po_drug_packaging_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
