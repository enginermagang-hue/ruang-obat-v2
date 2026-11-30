<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bast', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')->unique()
                ->constrained('distributions')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('bast_number', 50)->unique();
            $table->foreignId('received_by')
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('received_at');
            $table->string('signed_file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bast_discrepancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')
                ->constrained('bast')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('distribution_item_id')
                ->constrained('distribution_items')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('qty_short_base', 18, 4);
            $table->string('reason', 32);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bast_id', 'distribution_item_id'], 'bast_discrepancies_bast_item_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bast_discrepancies');
        Schema::dropIfExists('bast');
    }
};
