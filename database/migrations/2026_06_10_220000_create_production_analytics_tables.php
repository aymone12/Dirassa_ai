<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_activity_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 80);
            $table->nullableMorphs('source');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('activity_score')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['student_id', 'event_type', 'occurred_at'], 'idx_activity_student_type_time');
            $table->index(['student_id', 'occurred_at'], 'idx_activity_student_time');
        });

        Schema::create('student_point_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 80);
            $table->nullableMorphs('source');
            $table->integer('points');
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->unique(['student_id', 'source_type', 'source_id', 'event_type'], 'unique_student_point_source_event');
            $table->index(['student_id', 'occurred_at'], 'idx_points_student_time');
            $table->index('points', 'idx_points_value');
        });

        Schema::create('student_readiness_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('readiness_score')->default(0);
            $table->decimal('exercise_component', 5, 2)->default(0);
            $table->decimal('exam_component', 5, 2)->default(0);
            $table->decimal('mastery_component', 5, 2)->default(0);
            $table->decimal('activity_component', 5, 2)->default(0);
            $table->decimal('course_component', 5, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('calculated_at')->useCurrent();
            $table->timestamps();

            $table->index(['student_id', 'calculated_at'], 'idx_readiness_student_time');
        });

        Schema::create('student_competency_mastery', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('competency', 100);
            $table->unsignedTinyInteger('mastery_score')->default(0);
            $table->decimal('latest_score', 5, 2)->nullable();
            $table->unsignedInteger('attempts_count')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'competency'], 'unique_student_competency_mastery');
            $table->index(['student_id', 'mastery_score'], 'idx_competency_mastery_student_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_competency_mastery');
        Schema::dropIfExists('student_readiness_snapshots');
        Schema::dropIfExists('student_point_events');
        Schema::dropIfExists('student_activity_events');
    }
};
