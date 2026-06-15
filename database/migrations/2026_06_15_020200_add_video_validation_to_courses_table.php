<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'video_validation_status')) {
                $table->string('video_validation_status', 30)
                    ->default('unverified')
                    ->after('youtube_metadata');
                $table->index('video_validation_status', 'idx_courses_video_validation_status');
            }

            if (! Schema::hasColumn('courses', 'matched_query')) {
                $table->string('matched_query', 500)->nullable()->after('video_validation_status');
            }

            if (! Schema::hasColumn('courses', 'video_language_detected')) {
                $table->string('video_language_detected', 20)->nullable()->after('matched_query');
            }

        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'video_validation_status')) {
                $table->dropIndex('idx_courses_video_validation_status');
            }

            foreach (['video_language_detected', 'matched_query', 'video_validation_status'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
