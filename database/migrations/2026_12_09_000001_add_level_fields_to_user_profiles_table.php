<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->unsignedInteger('level')->default(1)->after('reminder_count');
            $table->unsignedInteger('consecutive_days')->default(0)->after('level');
            $table->date('last_active_date')->nullable()->after('consecutive_days');
            $table->string('grace_used_week', 10)->nullable()->after('last_active_date');
            $table->string('welcome_back_message')->nullable()->after('grace_used_week');
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'level',
                'consecutive_days',
                'last_active_date',
                'grace_used_week',
                'welcome_back_message',
            ]);
        });
    }
};
