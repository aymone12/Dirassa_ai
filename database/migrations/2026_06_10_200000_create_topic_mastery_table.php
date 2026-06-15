<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topic_mastery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic_key', 120);
            $table->string('topic_label', 200);
            $table->unsignedTinyInteger('mastery_score')->default(0);
            $table->unsignedTinyInteger('repetitions')->default(0);
            $table->decimal('ease_factor', 4, 2)->default(2.50);
            $table->unsignedSmallInteger('interval_days')->default(1);
            $table->timestamp('next_review_at')->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->unsignedTinyInteger('high_score_streak')->default(0);
            $table->unsignedTinyInteger('low_score_streak')->default(0);
            $table->enum('recommended_difficulty', ['facile', 'moyen', 'difficile'])->default('moyen');
            $table->enum('mode', ['normal', 'harder', 'remediation'])->default('normal');
            $table->json('remediation_meta')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'topic_key'], 'unique_student_topic_mastery');
            $table->index(['student_id', 'mode'], 'idx_topic_mastery_student_mode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topic_mastery');
    }
};
