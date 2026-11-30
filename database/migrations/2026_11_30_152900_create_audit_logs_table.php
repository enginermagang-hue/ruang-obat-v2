<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('facility_id')->nullable()
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('event_group', 32);
            $table->string('event', 64);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('doc_ref', 100)->nullable();
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->string('ip_address', 45);
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'audit_logs_user_created_index');
            $table->index(['event_group', 'created_at'], 'audit_logs_event_group_created_index');
            $table->index(['subject_type', 'subject_id'], 'audit_logs_subject_index');
            $table->index(['facility_id', 'created_at'], 'audit_logs_facility_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
