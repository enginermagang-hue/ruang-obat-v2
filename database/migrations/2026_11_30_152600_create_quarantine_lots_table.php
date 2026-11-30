<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quarantine_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_lot_id')->unique()
                ->constrained('stock_lots')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('reason', 32);
            $table->timestamp('quarantined_at');
            $table->string('label_code', 64)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarantine_lots');
    }
};
