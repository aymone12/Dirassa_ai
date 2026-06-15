<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mock_exams') && ! Schema::hasColumn('mock_exams', 'national_average')) {
            Schema::table('mock_exams', function (Blueprint $table) {
                $table->decimal('national_average', 4, 1)->nullable()->after('total_points');
            });
        }

        if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'national_average')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->decimal('national_average', 4, 1)->nullable()->after('exam_year');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mock_exams') && Schema::hasColumn('mock_exams', 'national_average')) {
            Schema::table('mock_exams', function (Blueprint $table) {
                $table->dropColumn('national_average');
            });
        }

        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'national_average')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('national_average');
            });
        }
    }
};
