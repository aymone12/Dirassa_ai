<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'school_start_time')) {
                $table->time('school_start_time')->nullable()->after('weeks_until_bac');
            }

            if (! Schema::hasColumn('students', 'school_end_time')) {
                $table->time('school_end_time')->nullable()->after('school_start_time');
            }

            if (! Schema::hasColumn('students', 'daily_study_hours')) {
                $table->unsignedTinyInteger('daily_study_hours')->default(2)->after('school_end_time');
            }

            if (! Schema::hasColumn('students', 'preferred_study_start')) {
                $table->time('preferred_study_start')->nullable()->after('daily_study_hours');
            }

            if (! Schema::hasColumn('students', 'break_duration_minutes')) {
                $table->unsignedTinyInteger('break_duration_minutes')->default(30)->after('preferred_study_start');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('students', 'break_duration_minutes') ? 'break_duration_minutes' : null,
                Schema::hasColumn('students', 'preferred_study_start') ? 'preferred_study_start' : null,
                Schema::hasColumn('students', 'daily_study_hours') ? 'daily_study_hours' : null,
                Schema::hasColumn('students', 'school_end_time') ? 'school_end_time' : null,
                Schema::hasColumn('students', 'school_start_time') ? 'school_start_time' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
