<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            if (! Schema::hasColumn('exams', 'academic_level')) {
                $table->string('academic_level', 20)->default('2eme_bac')->after('level');
            }

            if (! Schema::hasColumn('exams', 'track')) {
                $table->string('track', 80)->nullable()->after('academic_level');
            }
        });

        Schema::table('mock_exams', function (Blueprint $table) {
            if (! Schema::hasColumn('mock_exams', 'academic_level')) {
                $table->string('academic_level', 20)->default('2eme_bac')->after('subject_id');
            }

            if (! Schema::hasColumn('mock_exams', 'exam_type')) {
                $table->string('exam_type', 30)->default('nationale')->after('academic_level');
            }

            if (! Schema::hasColumn('mock_exams', 'track')) {
                $table->string('track', 80)->nullable()->after('exam_type');
            }
        });

        DB::table('exams')
            ->where('exam_type', 'regionale')
            ->update(['academic_level' => '1ere_bac', 'track' => 'regional']);

        DB::table('exams')
            ->whereIn('exam_type', ['nationale', 'blanc'])
            ->update(['academic_level' => '2eme_bac']);
    }

    public function down(): void
    {
        Schema::table('mock_exams', function (Blueprint $table) {
            foreach (['academic_level', 'exam_type', 'track'] as $column) {
                if (Schema::hasColumn('mock_exams', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('exams', function (Blueprint $table) {
            foreach (['academic_level', 'track'] as $column) {
                if (Schema::hasColumn('exams', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
