<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drugs', function (Blueprint $table) {
            $table->id();
            $table->string('kfa_bza_code', 8)->nullable();
            $table->string('kfa_pov_code', 8)->nullable();
            $table->string('kfa_poa_code', 8)->nullable();
            $table->string('kfa_poak_code', 8)->nullable();
            $table->string('generic_name', 200);
            $table->string('brand_name', 200)->nullable();
            $table->string('strength', 100)->nullable();
            $table->string('dosage_form', 100)->nullable();
            $table->string('ucum_unit', 64)->nullable();
            $table->string('category', 100);
            $table->string('abc_class', 1)->nullable();
            $table->string('ven_class', 1)->nullable();
            $table->boolean('is_lasa')->default(false);
            $table->boolean('is_high_alert')->default(false);
            $table->boolean('is_narcotic')->default(false);
            $table->boolean('is_vaccine')->default(false);
            $table->decimal('min_stock_base', 18, 4)->default(0);
            $table->smallInteger('near_ed_months')->default(6);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('generic_name');
            $table->index('kfa_poak_code');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drugs');
    }
};
