<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lplpo_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->date('period_month');
            $table->string('period_type', 16)->default('MONTHLY');
            $table->string('status', 16)->default('draft');
            $table->foreignId('generated_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['facility_id', 'period_month', 'period_type'], 'lplpo_reports_period_unique');
            $table->index(['facility_id', 'status']);
        });

        Schema::create('lplpo_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lplpo_report_id')
                ->constrained('lplpo_reports')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('stock_start_base', 18, 4)->default(0);
            $table->decimal('received_base', 18, 4)->default(0);
            $table->decimal('provision_base', 18, 4)->default(0);
            $table->decimal('usage_base', 18, 4)->default(0);
            $table->decimal('stock_end_base', 18, 4)->default(0);
            $table->decimal('stock_optimum_base', 18, 4)->default(0);
            $table->decimal('requested_base', 18, 4)->default(0);
            $table->decimal('granted_base', 18, 4)->nullable();
            $table->json('per_fund_json')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['lplpo_report_id', 'drug_id'], 'lplpo_lines_report_drug_unique');
        });

        Schema::create('lplpo_sub_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lplpo_report_id')
                ->constrained('lplpo_reports')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('sub_unit_facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->json('snapshot_json');
            $table->timestamps();

            $table->unique(['lplpo_report_id', 'sub_unit_facility_id'], 'lplpo_sub_units_report_facility_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lplpo_sub_units');
        Schema::dropIfExists('lplpo_lines');
        Schema::dropIfExists('lplpo_reports');
    }
};
