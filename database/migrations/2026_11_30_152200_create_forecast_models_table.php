<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('dataset_id')
                ->constrained('forecast_datasets')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('architecture', 16)->default('12-12-1');
            $table->string('activation', 16)->default('sigmoid');
            $table->decimal('learning_rate', 6, 4)->default(0.1);
            $table->smallInteger('max_epochs')->default(1000);
            $table->decimal('target_error', 10, 6)->nullable();
            $table->decimal('split_ratio', 4, 2)->default(0.70);
            $table->integer('random_seed')->nullable();
            $table->longText('weights_json');
            $table->decimal('mape', 6, 2)->nullable();
            $table->decimal('smape', 6, 2)->nullable();
            $table->decimal('mse', 10, 6)->nullable();
            $table->decimal('rmse', 10, 6)->nullable();
            $table->string('status', 16)->default('training');
            $table->string('failure_reason')->nullable();
            $table->integer('model_version');
            $table->foreignId('trained_by')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();

            $table->unique(['facility_id', 'drug_id', 'model_version'], 'forecast_models_facility_drug_version_unique');
            $table->index(['facility_id', 'drug_id', 'status'], 'forecast_models_facility_drug_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_models');
    }
};
