<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planner_video_recommendations', function (Blueprint $table) {
            $table->id();
            $table->string('lesson_id', 40)->unique();
            $table->string('lesson_title', 200);
            $table->string('subject', 100);
            $table->string('video_id', 30)->nullable();
            $table->string('title', 255)->nullable();
            $table->string('channel', 255)->nullable();
            $table->string('thumbnail', 500)->nullable();
            $table->string('youtube_url', 500)->nullable();
            $table->string('embed_url', 500)->nullable();
            $table->unsignedSmallInteger('duration_min')->default(0);
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('like_count')->default(0);
            $table->decimal('relevance_score', 6, 2)->nullable();
            $table->boolean('has_trusted_video')->default(false);
            $table->boolean('manual_override')->default(false);
            $table->boolean('is_approved')->default(false);
            $table->foreignId('override_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('fallback_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('searched_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['subject', 'has_trusted_video']);
            $table->index(['manual_override', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planner_video_recommendations');
    }
};
