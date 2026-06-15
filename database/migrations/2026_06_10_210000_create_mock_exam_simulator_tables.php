<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mock_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_seconds')->default(10800);
            $table->decimal('total_points', 5, 2)->default(20);
            $table->json('layout_json')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_premium')->default(false);
            $table->timestamps();

            $table->index(['subject_id', 'is_published'], 'idx_mock_exams_subject_published');
        });

        Schema::create('mock_exam_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mock_exam_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('part_number');
            $table->string('title', 200);
            $table->text('instructions')->nullable();
            $table->decimal('points_max', 5, 2)->default(0);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['mock_exam_id', 'part_number'], 'unique_mock_exam_part_number');
        });

        Schema::create('mock_exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mock_exam_part_id')->constrained()->cascadeOnDelete();
            $table->string('question_number', 20);
            $table->enum('type', ['qcm', 'probleme', 'schema'])->default('probleme');
            $table->text('question');
            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();
            $table->json('rubric')->nullable();
            $table->string('competency', 100);
            $table->decimal('points', 5, 2)->default(1);
            $table->boolean('auto_gradable')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['mock_exam_part_id', 'competency'], 'idx_mock_exam_questions_part_competency');
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('mock_exam_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->enum('status', ['in_progress', 'submitted', 'expired', 'under_review', 'graded'])->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->decimal('score_out_of_20', 5, 2)->nullable();
            $table->decimal('auto_score', 5, 2)->default(0);
            $table->boolean('manual_score_pending')->default(false);
            $table->string('report_pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'mock_exam_id', 'attempt_number'], 'unique_student_mock_exam_attempt');
            $table->index(['student_id', 'status'], 'idx_exam_attempts_student_status');
        });

        Schema::create('exam_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mock_exam_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->boolean('is_auto_graded')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->decimal('points_awarded', 5, 2)->default(0);
            $table->boolean('needs_manual_review')->default(false);
            $table->text('reviewer_notes')->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'mock_exam_question_id'], 'unique_attempt_question_answer');
        });

        Schema::create('exam_competency_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('competency', 100);
            $table->decimal('score', 5, 2)->default(0);
            $table->decimal('max_score', 5, 2)->default(0);
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'competency'], 'unique_attempt_competency');
        });

        Schema::create('exam_national_benchmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('competency', 100);
            $table->decimal('national_avg_score', 5, 2)->default(0);
            $table->unsignedInteger('national_avg_time_seconds')->default(0);
            $table->year('exam_year')->nullable();
            $table->timestamps();

            $table->unique(['subject_id', 'competency', 'exam_year'], 'unique_subject_competency_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_national_benchmarks');
        Schema::dropIfExists('exam_competency_scores');
        Schema::dropIfExists('exam_attempt_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('mock_exam_questions');
        Schema::dropIfExists('mock_exam_parts');
        Schema::dropIfExists('mock_exams');
    }
};
