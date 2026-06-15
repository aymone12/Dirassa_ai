<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lesson_progress MODIFY status ENUM('not_started', 'in_progress', 'completed', 'quiz_failed') DEFAULT 'not_started'");
        }

        Schema::create('planner_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('lesson_id', 20);
            $table->string('subject', 100);
            $table->string('lesson_title', 200);
            $table->unsignedTinyInteger('score_percentage');
            $table->unsignedSmallInteger('points_earned');
            $table->json('answers');
            $table->json('score_result');
            $table->timestamp('completed_at')->useCurrent();
            $table->timestamps();

            $table->index(['student_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planner_quiz_attempts');
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lesson_progress MODIFY status ENUM('not_started', 'in_progress', 'completed') DEFAULT 'not_started'");
        }
    }
};
