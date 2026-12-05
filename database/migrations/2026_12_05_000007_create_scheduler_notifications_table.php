<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('scheduler_notifications')) {
            Schema::create('scheduler_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('religion_id')->nullable()->constrained()->nullOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->timestamps();

                $table->index(['start_date', 'end_date']);
            });
        }

        if (!Schema::hasTable('scheduler_notification_questions')) {
            Schema::create('scheduler_notification_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('scheduler_notification_id');
                $table->foreign('scheduler_notification_id', 'snq_sn_id_fk')
                    ->references('id')
                    ->on('scheduler_notifications')
                    ->cascadeOnDelete();
                $table->foreignId('question_id')
                    ->constrained('questions')
                    ->cascadeOnDelete();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_notification_questions');
        Schema::dropIfExists('scheduler_notifications');
    }
};
