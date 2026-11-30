<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('batch_no', 64);
            $table->date('expired_date');
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('state', 16)->default('AVAILABLE');
            $table->decimal('qty_on_hand_base', 18, 4)->default(0);
            $table->decimal('unit_cost', 18, 2)->nullable();
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['facility_id', 'drug_id', 'batch_no', 'expired_date', 'fund_source_id', 'state'],
                'stock_lots_lock_unique'
            );
            $table->index(['facility_id', 'drug_id', 'expired_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_lots');
    }
};
