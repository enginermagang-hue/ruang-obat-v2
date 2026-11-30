<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_train_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forecast_model_id')
                ->constrained('forecast_models')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->smallInteger('epoch');
            $table->decimal('mse', 10, 6);
            $table->decimal('learning_rate', 6, 4)->nullable();
            $table->timestamp('logged_at')->useCurrent();

            $table->unique(['forecast_model_id', 'epoch'], 'forecast_train_logs_model_epoch_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_train_logs');
    }
};
