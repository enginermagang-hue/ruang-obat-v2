<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('parent_facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('request_type', 16);
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('request_number', 50)->unique();
            $table->date('period');
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->index(['facility_id', 'status']);
            $table->index(['parent_facility_id', 'period']);
        });

        Schema::create('stock_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')
                ->constrained('stock_requests')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_requested_base', 18, 4)->default(0);
            $table->decimal('qty_approved_base', 18, 4)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['request_id', 'drug_id'], 'stock_request_items_request_drug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_request_items');
        Schema::dropIfExists('stock_requests');
    }
};
