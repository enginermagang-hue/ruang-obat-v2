<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drug_packagings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drug_id')
                ->constrained('drugs')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->smallInteger('level');
            $table->string('unit_name', 50);
            $table->decimal('qty_in_base', 12, 4);
            $table->foreignId('parent_id')->nullable()
                ->constrained('drug_packagings')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->boolean('is_default_purchase')->default(false);
            $table->timestamps();

            $table->unique(['drug_id', 'level', 'unit_name'], 'drug_packagings_drug_level_unit_unique');
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_packagings');
    }
};
