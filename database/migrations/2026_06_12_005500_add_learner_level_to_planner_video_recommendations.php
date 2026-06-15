<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planner_video_recommendations', function (Blueprint $table) {
            $table->string('learner_level', 20)->default('intermediate')->after('subject');
        });

        Schema::table('planner_video_recommendations', function (Blueprint $table) {
            $table->dropUnique(['lesson_id']);
            $table->unique(['lesson_id', 'learner_level'], 'planner_video_lesson_level_unique');
        });
    }

    public function down(): void
    {
        Schema::table('planner_video_recommendations', function (Blueprint $table) {
            $table->dropUnique('planner_video_lesson_level_unique');
            $table->unique('lesson_id');
            $table->dropColumn('learner_level');
        });
    }
};
