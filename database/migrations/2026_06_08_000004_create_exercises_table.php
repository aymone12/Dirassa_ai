<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['qcm', 'vrai_faux', 'calcul', 'probleme', 'texte_lacunaire']);
            $table->text('question');
            $table->text('question_ar')->nullable();
            $table->json('options')->nullable()->comment('Array of options for QCM type');
            $table->text('correct_answer');
            $table->text('explanation')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->unsignedTinyInteger('points')->default(10);
            $table->enum('difficulty', ['facile', 'moyen', 'difficile'])->default('moyen');
            $table->unsignedSmallInteger('time_limit_seconds')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['course_id', 'difficulty'], 'idx_exercises_course_difficulty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
