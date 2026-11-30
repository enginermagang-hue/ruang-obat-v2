<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_in_transit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')
                ->constrained('distributions')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('distribution_item_id')
                ->constrained('distribution_items')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('from_facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('to_facility_id')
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
            $table->decimal('qty_base', 18, 4);
            $table->string('status', 16)->default('in_transit');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->smallInteger('days_in_transit')->nullable();
            $table->timestamps();

            $table->index(['to_facility_id', 'status'], 'stock_in_transit_to_status_index');
            $table->index('days_in_transit');
            $table->index('distribution_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_in_transit');
    }
};
