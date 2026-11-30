<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->date('window_start');
            $table->date('window_end');
            $table->json('series_json');
            $table->decimal('min_value', 18, 4);
            $table->decimal('max_value', 18, 4);
            $table->string('source', 16);
            $table->char('data_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['facility_id', 'drug_id', 'window_end'], 'forecast_datasets_facility_drug_window_index');
            $table->index('data_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_datasets');
    }
};
