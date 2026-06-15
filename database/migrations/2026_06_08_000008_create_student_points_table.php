<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_points')->default(0);
            $table->unsignedInteger('weekly_points')->default(0);
            $table->unsignedInteger('monthly_points')->default(0);
            $table->unsignedInteger('rank_global')->nullable();
            $table->unsignedInteger('rank_level')->nullable()->comment('Rank within same level');
            $table->unsignedInteger('rank_city')->nullable();
            $table->unsignedTinyInteger('streak_days')->default(0);
            $table->unsignedTinyInteger('longest_streak')->default(0);
            $table->date('last_activity_date')->nullable();
            $table->json('badge_data')->nullable()->comment('Array of earned badge IDs');
            $table->timestamp('last_updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('total_points', 'idx_student_points_total');
            $table->index('weekly_points', 'idx_student_points_weekly');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_points');
    }
};
