<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->foreignId('fund_source_id')
                ->constrained('fund_sources')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('pagu', 18, 2);
            $table->decimal('committed', 18, 2)->default(0);
            $table->decimal('actual', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['year', 'fund_source_id', 'facility_id'], 'budgets_year_source_facility_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
