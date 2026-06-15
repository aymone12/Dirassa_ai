<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->json('schedule_data')->nullable();
            $table->json('subject_levels')->nullable();
            $table->unsignedTinyInteger('bac_readiness')->default(0);
            $table->boolean('onboarding_complete')->default(false);
            $table->unsignedSmallInteger('weeks_until_bac')->nullable();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable();
        });

        Schema::table('student_results', function (Blueprint $table) {
            $table->unsignedInteger('time_spent_seconds')->nullable();
            $table->unsignedTinyInteger('violations_count')->default(0);
            $table->boolean('auto_submitted')->default(false);
        });

        Schema::create('course_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seconds_watched')->default(0);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->boolean('is_video_completed')->default(false);
            $table->timestamp('last_watched_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'course_id'], 'unique_student_course_progress');
            $table->index(['student_id', 'is_video_completed'], 'idx_course_progress_student_completed');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_progress');

        Schema::table('student_results', function (Blueprint $table) {
            $table->dropColumn(['time_spent_seconds', 'violations_count', 'auto_submitted']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('duration_seconds');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'schedule_data',
                'subject_levels',
                'bac_readiness',
                'onboarding_complete',
                'weeks_until_bac',
            ]);
        });
    }
};
