<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homework_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('homework_questions', 'correction_status')) {
                $table->string('correction_status', 40)->default('not_submitted')->after('attachment_excerpt');
                $table->index('correction_status', 'idx_homework_correction_status');
            }

            if (! Schema::hasColumn('homework_questions', 'extracted_answer')) {
                $table->text('extracted_answer')->nullable()->after('correction_status');
            }

            if (! Schema::hasColumn('homework_questions', 'score_percentage')) {
                $table->unsignedTinyInteger('score_percentage')->nullable()->after('extracted_answer');
            }

            if (! Schema::hasColumn('homework_questions', 'correction_feedback')) {
                $table->json('correction_feedback')->nullable()->after('score_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('homework_questions', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('homework_questions', 'correction_feedback') ? 'correction_feedback' : null,
                Schema::hasColumn('homework_questions', 'score_percentage') ? 'score_percentage' : null,
                Schema::hasColumn('homework_questions', 'extracted_answer') ? 'extracted_answer' : null,
                Schema::hasColumn('homework_questions', 'correction_status') ? 'correction_status' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
