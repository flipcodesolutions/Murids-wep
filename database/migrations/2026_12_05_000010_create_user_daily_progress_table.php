<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_daily_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('progress_date');
            $table->unsignedInteger('app_open_count')->default(0);
            $table->unsignedInteger('app_open_points')->default(0);
            $table->unsignedInteger('reminder_open_count')->default(0);
            $table->unsignedInteger('reminder_respond_count')->default(0);
            $table->unsignedInteger('reminder_points')->default(0);
            $table->unsignedInteger('consistency_points')->default(0);
            $table->json('opened_question_ids')->nullable();
            $table->json('responded_question_ids')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'progress_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_daily_progress');
    }
};
