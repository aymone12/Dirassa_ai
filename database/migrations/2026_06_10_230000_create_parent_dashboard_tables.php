<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY subscription_plan ENUM('free', 'pro', 'premium', 'famille') DEFAULT 'free'");
            DB::statement("ALTER TABLE payments MODIFY plan ENUM('pro', 'premium', 'famille')");
        }

        Schema::create('parent_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('relationship', 50)->default('parent');
            $table->boolean('is_primary')->default(false);
            $table->timestamp('linked_at')->useCurrent();
            $table->timestamps();

            $table->unique(['parent_user_id', 'student_id']);
            $table->index(['student_id', 'is_primary']);
        });

        Schema::create('parent_study_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('weekly_study_minutes')->default(0);
            $table->unsignedTinyInteger('minimum_average_score')->default(0);
            $table->unsignedSmallInteger('weekly_exercises_target')->default(0);
            $table->boolean('alert_on_inactivity')->default(true);
            $table->json('subject_targets')->nullable();
            $table->timestamp('active_from')->nullable();
            $table->timestamps();

            $table->unique(['parent_user_id', 'student_id']);
        });

        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('study_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slot', 40);
            $table->string('subject', 80)->nullable();
            $table->string('topic')->nullable();
            $table->timestamp('scheduled_start_at');
            $table->timestamp('scheduled_end_at')->nullable();
            $table->enum('status', ['planned', 'completed', 'missed', 'cancelled'])->default('planned');
            $table->timestamp('completed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'scheduled_start_at', 'status'], 'idx_sessions_student_time_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_sessions');
        Schema::dropIfExists('parent_study_goals');
        Schema::dropIfExists('parent_student');

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY subscription_plan ENUM('free', 'pro', 'premium') DEFAULT 'free'");
            DB::statement("ALTER TABLE payments MODIFY plan ENUM('pro', 'premium')");
        }
    }
};
