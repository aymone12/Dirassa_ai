<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_points', function (Blueprint $table) {
            if (! Schema::hasColumn('student_points', 'coins')) {
                $table->unsignedInteger('coins')->default(0)->after('total_points');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_points', function (Blueprint $table) {
            if (Schema::hasColumn('student_points', 'coins')) {
                $table->dropColumn('coins');
            }
        });
    }
};
