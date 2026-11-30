<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->date('period');
            $table->string('status', 16)->default('draft');
            $table->boolean('reason_required')->default(true);
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
        });

        Schema::create('stock_opname_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opname_id')
                ->constrained('stock_opnames')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('stock_lot_id')
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('system_qty_base', 18, 4)->default(0);
            $table->decimal('physical_qty_base', 18, 4)->default(0);
            $table->decimal('diff_base', 18, 4)->default(0);
            $table->text('reason');
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->unique(['opname_id', 'stock_lot_id'], 'opname_lines_opname_lot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_lines');
        Schema::dropIfExists('stock_opnames');
    }
};
