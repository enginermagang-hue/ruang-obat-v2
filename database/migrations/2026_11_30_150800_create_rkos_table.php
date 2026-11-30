<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rkos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->smallInteger('year');
            $table->string('source_channel', 16);
            $table->string('status', 16)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'year'], 'rkos_facility_year_unique');
            $table->index(['facility_id', 'status']);
        });

        Schema::create('rko_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rko_id')
                ->constrained('rkos')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('avg_usage_12m', 18, 4)->default(0);
            $table->decimal('buffer_pct', 6, 2)->default(0);
            $table->decimal('lead_time_months', 6, 2)->default(0);
            $table->decimal('stock_end_base', 18, 4)->default(0);
            $table->decimal('need_base', 18, 4)->default(0);
            $table->text('justification')->nullable();
            $table->timestamps();

            $table->unique(['rko_id', 'drug_id'], 'rko_lines_rko_drug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rko_lines');
        Schema::dropIfExists('rkos');
    }
};
