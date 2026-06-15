<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_tutor_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 120);
            $table->string('chapter', 160)->nullable();
            $table->unsignedTinyInteger('current_session')->nullable();
            $table->json('completed_sessions')->nullable();
            $table->text('last_summary')->nullable();
            $table->timestamp('last_interaction_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'subject'], 'ai_tutor_progress_student_subject_unique');
            $table->index(['student_id', 'last_interaction_at'], 'ai_tutor_progress_student_activity_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tutor_progress');
    }
};
