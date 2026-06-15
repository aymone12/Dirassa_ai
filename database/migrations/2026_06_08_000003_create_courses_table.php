<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $supportsFullText = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('courses', function (Blueprint $table) use ($supportsFullText) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('title_ar', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('youtube_link', 500)->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->enum('level', ['BAC_PC', 'ALL'])->default('BAC_PC')
                  ->comment('BAC_PC = specific to Bac PC; ALL = shared content (Français, Arabe, Philo)');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->enum('difficulty', ['facile', 'moyen', 'difficile'])->default('moyen');
            $table->boolean('is_free')->default(true);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->json('youtube_metadata')->nullable()
                  ->comment('Stores: id, title, channel, thumbnail, duration_minutes, view_count, published_at, youtube_url, embed_url, score, fetched_at');
            $table->timestamps();

            $table->index(['subject_id', 'level'], 'idx_courses_subject_level');
            $table->index('is_published', 'idx_courses_published');

            if ($supportsFullText) {
                $table->fullText(['title', 'description'], 'idx_courses_search');
            } else {
                $table->index('title', 'idx_courses_search');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
