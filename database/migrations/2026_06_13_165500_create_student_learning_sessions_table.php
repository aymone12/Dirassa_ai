<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 120);
            $table->string('subject_key', 80);
            $table->string('chapter', 160);
            $table->unsignedTinyInteger('session_number');
            $table->string('lesson_id', 40);
            $table->string('title', 200);
            $table->enum('type', ['lesson', 'practice', 'mixed_review', 'exam_simulation'])->default('lesson');
            $table->enum('status', ['locked', 'available', 'in_progress', 'completed', 'review'])->default('locked');
            $table->date('scheduled_for')->nullable();
            $table->time('scheduled_start')->nullable();
            $table->time('scheduled_end')->nullable();
            $table->string('video_id', 40)->nullable();
            $table->string('video_title')->nullable();
            $table->string('video_embed_url')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'lesson_id'], 'student_learning_sessions_student_lesson_unique');
            $table->index(['student_id', 'subject_key', 'status'], 'student_learning_sessions_subject_status_idx');
            $table->index(['student_id', 'scheduled_for'], 'student_learning_sessions_schedule_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_learning_sessions');
    }
};
