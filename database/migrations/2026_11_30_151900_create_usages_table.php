<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('stock_lot_id')
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_base', 18, 4);
            $table->string('unit_label', 50)->nullable();
            $table->string('activity_type', 32);
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->date('used_at');
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->index(['facility_id', 'used_at']);
            $table->index(['drug_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usages');
    }
};
