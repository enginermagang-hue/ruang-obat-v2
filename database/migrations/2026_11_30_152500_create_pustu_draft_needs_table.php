<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pustu_draft_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->smallInteger('period_year');
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('consumed_base', 18, 4)->default(0);
            $table->decimal('stock_end_base', 18, 4)->default(0);
            $table->integer('visit_count')->nullable();
            $table->string('morbidity_note', 255)->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'period_year']);
            $table->unique(['facility_id', 'period_year', 'drug_id'], 'pustu_draft_needs_facility_year_drug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pustu_draft_needs');
    }
};
