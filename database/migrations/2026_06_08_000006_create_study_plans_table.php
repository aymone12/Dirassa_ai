<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('plan_date');
            $table->json('morning_session')->nullable()->comment('{"subjects":[],"duration_min":int,"tasks":[]}');
            $table->json('afternoon_session')->nullable();
            $table->json('evening_session')->nullable();
            $table->boolean('is_ai_generated')->default(false);
            $table->unsignedTinyInteger('completion_percent')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'plan_date'], 'unique_student_plan_date');
            $table->index(['student_id', 'plan_date'], 'idx_study_plans_student_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plans');
    }
};
