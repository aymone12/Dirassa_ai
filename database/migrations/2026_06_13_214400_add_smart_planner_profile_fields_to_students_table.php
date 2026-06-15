<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'arrival_home_time')) {
                $table->time('arrival_home_time')->nullable()->after('school_end_time');
            }

            if (! Schema::hasColumn('students', 'school_days')) {
                $table->json('school_days')->nullable()->after('arrival_home_time');
            }

            if (! Schema::hasColumn('students', 'target_grade')) {
                $table->decimal('target_grade', 4, 1)->nullable()->after('school_days');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('students', 'target_grade') ? 'target_grade' : null,
                Schema::hasColumn('students', 'school_days') ? 'school_days' : null,
                Schema::hasColumn('students', 'arrival_home_time') ? 'arrival_home_time' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
