<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $supportsFullText = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('homework_questions', function (Blueprint $table) use ($supportsFullText) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 100)->nullable();
            $table->string('level', 50)->nullable();
            $table->text('question');
            $table->text('ai_response')->nullable();
            $table->unsignedSmallInteger('tokens_used')->nullable();
            $table->unsignedSmallInteger('response_time_ms')->nullable();
            $table->boolean('was_helpful')->nullable()->comment('Student feedback thumbs up/down');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_id', 'created_at'], 'idx_homework_student_created');

            if ($supportsFullText) {
                $table->fullText('question', 'idx_homework_search');
            } else {
                $table->index('student_id', 'idx_homework_search');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework_questions');
    }
};
