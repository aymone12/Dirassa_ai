<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planner_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_learning_session_id')->constrained('student_learning_sessions')->cascadeOnDelete();
            $table->string('lesson_id', 40);
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->string('exercise_set_id', 80)->nullable();
            $table->string('quiz_id', 80)->nullable();
            $table->string('event_type', 40);
            $table->string('title', 200);
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->enum('status', ['not_started', 'in_progress', 'completed', 'skipped'])->default('not_started');
            $table->decimal('priority_score', 4, 1)->default(5.0);
            $table->unsignedSmallInteger('xp_reward')->default(25);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->json('objectives')->nullable();
            $table->json('resources')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'start_time']);
            $table->index(['student_id', 'lesson_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planner_events');
    }
};
