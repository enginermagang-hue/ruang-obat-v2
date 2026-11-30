<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('ba_number', 50)->unique();
            $table->string('method', 64);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->string('witness_1', 150);
            $table->string('witness_2', 150);
            $table->string('witness_role', 100);
            $table->string('file_path')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
        });

        Schema::create('destruction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destruction_id')
                ->constrained('destructions')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('stock_lot_id')
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_base', 18, 4);
            $table->timestamps();

            $table->unique(['destruction_id', 'stock_lot_id'], 'destruction_items_destruction_lot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destruction_items');
        Schema::dropIfExists('destructions');
    }
};
