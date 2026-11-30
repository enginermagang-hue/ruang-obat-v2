<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forecast_model_id')
                ->constrained('forecast_models')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->date('period_month');
            $table->string('run_type', 16);
            $table->decimal('predicted_base', 18, 4);
            $table->decimal('actual_base', 18, 4)->nullable();
            $table->decimal('error_pct', 6, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['forecast_model_id', 'period_month', 'run_type'], 'forecast_runs_model_period_type_unique');
            $table->index(['facility_id', 'drug_id', 'period_month'], 'forecast_runs_facility_drug_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_runs');
    }
};
