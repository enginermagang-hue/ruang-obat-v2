<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok minimum/maksimum dan ambang near-ED per fasilitas (Database-Schema.md §3.8a).
 * Menggantikan `drugs.min_stock_base` yang global; nilai per fasilitas memungkinkan
 * IFK, RS, dan PKM/Pustu memakai ambang berbeda untuk obat yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_drug_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('min_stock_base', 18, 4)->default(0);
            $table->decimal('max_stock_base', 18, 4)->nullable();
            $table->smallInteger('near_ed_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['facility_id', 'drug_id'], 'facility_drug_settings_facility_drug_unique');
            $table->index(['facility_id', 'is_active'], 'facility_drug_settings_facility_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_drug_settings');
    }
};
