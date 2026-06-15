<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->text('answer_submitted');
            $table->boolean('is_correct');
            $table->unsignedTinyInteger('points_earned')->default(0);
            $table->unsignedSmallInteger('time_taken_seconds')->nullable();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->timestamp('completed_at');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['student_id', 'exercise_id', 'attempt_number'], 'unique_student_exercise_attempt');
            $table->index(['student_id', 'completed_at'], 'idx_student_results_student_completed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_results');
    }
};
