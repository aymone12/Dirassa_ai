<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_attempts')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE exam_attempts MODIFY student_id BIGINT UNSIGNED NULL");
                DB::statement("ALTER TABLE exam_attempts MODIFY mock_exam_id BIGINT UNSIGNED NULL");
                DB::statement("ALTER TABLE exam_attempts MODIFY status ENUM('in_progress','submitted','expired','under_review','graded') NOT NULL DEFAULT 'in_progress'");
            }

            Schema::table('exam_attempts', function (Blueprint $table) {
                if (! Schema::hasColumn('exam_attempts', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
                }

                if (! Schema::hasColumn('exam_attempts', 'exam_id')) {
                    $table->foreignId('exam_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
                }

                if (! Schema::hasColumn('exam_attempts', 'total_score')) {
                    $table->decimal('total_score', 4, 2)->nullable()->after('time_spent_seconds');
                }

                if (! Schema::hasColumn('exam_attempts', 'manual_score')) {
                    $table->decimal('manual_score', 4, 2)->nullable()->after('auto_score');
                }

                if (! Schema::hasColumn('exam_attempts', 'needs_review')) {
                    $table->boolean('needs_review')->default(false)->after('manual_score');
                }

                if (! Schema::hasColumn('exam_attempts', 'score_breakdown')) {
                    $table->json('score_breakdown')->nullable()->after('needs_review');
                }

                if (! Schema::hasColumn('exam_attempts', 'violations_count')) {
                    $table->unsignedInteger('violations_count')->default(0)->after('attempt_number');
                }

                if (! Schema::hasColumn('exam_attempts', 'deleted_at')) {
                    $table->softDeletes();
                }

                $table->index(['user_id', 'exam_id', 'status'], 'idx_exam_attempts_user_exam_status');
            });
        }

        if (! Schema::hasTable('exam_answers')) {
            Schema::create('exam_answers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
                $table->unsignedInteger('question_number')->default(0);
                $table->unsignedInteger('part_number')->default(1);
                $table->string('question_label', 50);
                $table->longText('answer_text')->nullable();
                $table->decimal('points_awarded', 4, 2)->nullable();
                $table->decimal('max_points', 4, 2)->nullable();
                $table->boolean('is_auto_graded')->default(false);
                $table->boolean('is_correct')->nullable();
                $table->unsignedInteger('time_spent_seconds')->default(0);
                $table->boolean('flagged_for_review')->default(false);
                $table->timestamps();

                $table->unique(['attempt_id', 'question_label'], 'unique_attempt_question_label');
                $table->index(['attempt_id', 'flagged_for_review'], 'idx_exam_answers_attempt_review');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_answers');

        if (Schema::hasTable('exam_attempts')) {
            Schema::table('exam_attempts', function (Blueprint $table) {
                foreach (['user_id', 'exam_id', 'total_score', 'manual_score', 'needs_review', 'score_breakdown', 'violations_count', 'deleted_at'] as $column) {
                    if (Schema::hasColumn('exam_attempts', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
