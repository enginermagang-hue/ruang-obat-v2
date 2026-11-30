<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('to_facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('request_id')->nullable()
                ->constrained('stock_requests')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('sbbk_number', 50)->unique();
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 16)->default('draft');
            $table->foreignId('issued_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->decimal('total_value', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['from_facility_id', 'status']);
            $table->index(['to_facility_id', 'status']);
        });

        Schema::create('distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')
                ->constrained('distributions')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('batch_no', 64);
            $table->date('expired_date');
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_issued_base', 18, 4)->default(0);
            $table->decimal('qty_received_base', 18, 4)->nullable();
            $table->decimal('unit_cost', 18, 2)->nullable();
            $table->timestamps();

            $table->index(['distribution_id', 'drug_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_items');
        Schema::dropIfExists('distributions');
    }
};
