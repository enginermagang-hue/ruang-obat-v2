<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('facility_id')->nullable()->after('id')
                ->constrained('facilities')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('google_id', 64)->nullable()->unique()->after('facility_id');
            $table->boolean('is_whitelisted')->default(false)->after('google_id');
            $table->string('status', 16)->default('pending')->after('is_whitelisted');
            $table->string('risk_role', 16)->default('OPERATOR')->after('status');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes()->after('updated_at');

            $table->index('facility_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['facility_id']);
            $table->dropUnique(['google_id']);
            $table->dropIndex(['facility_id']);
            $table->dropColumn([
                'facility_id',
                'google_id',
                'is_whitelisted',
                'status',
                'risk_role',
                'last_login_at',
                'last_login_ip',
                'deleted_at',
            ]);
        });
    }
};
