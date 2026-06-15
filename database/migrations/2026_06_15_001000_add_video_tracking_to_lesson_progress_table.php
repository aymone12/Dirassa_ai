<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            if (! Schema::hasColumn('lesson_progress', 'duration_seconds')) {
                $table->unsignedInteger('duration_seconds')->default(0)->after('video_position_sec');
            }
            if (! Schema::hasColumn('lesson_progress', 'watched_seconds')) {
                $table->unsignedInteger('watched_seconds')->default(0)->after('duration_seconds');
            }
            if (! Schema::hasColumn('lesson_progress', 'max_position_seconds')) {
                $table->unsignedInteger('max_position_seconds')->default(0)->after('watched_seconds');
            }
            if (! Schema::hasColumn('lesson_progress', 'focus_percentage')) {
                $table->unsignedTinyInteger('focus_percentage')->default(100)->after('minutes_studied');
            }
            if (! Schema::hasColumn('lesson_progress', 'inactive_seconds')) {
                $table->unsignedInteger('inactive_seconds')->default(0)->after('focus_percentage');
            }
            if (! Schema::hasColumn('lesson_progress', 'tab_switch_count')) {
                $table->unsignedSmallInteger('tab_switch_count')->default(0)->after('inactive_seconds');
            }
            if (! Schema::hasColumn('lesson_progress', 'skip_attempts')) {
                $table->unsignedSmallInteger('skip_attempts')->default(0)->after('tab_switch_count');
            }
            if (! Schema::hasColumn('lesson_progress', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('skip_attempts');
            }
            if (! Schema::hasColumn('lesson_progress', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('started_at');
            }
            if (! Schema::hasColumn('lesson_progress', 'quiz_unlocked_at')) {
                $table->timestamp('quiz_unlocked_at')->nullable()->after('completed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            foreach ([
                'duration_seconds',
                'watched_seconds',
                'max_position_seconds',
                'focus_percentage',
                'inactive_seconds',
                'tab_switch_count',
                'skip_attempts',
                'started_at',
                'completed_at',
                'quiz_unlocked_at',
            ] as $column) {
                if (Schema::hasColumn('lesson_progress', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
