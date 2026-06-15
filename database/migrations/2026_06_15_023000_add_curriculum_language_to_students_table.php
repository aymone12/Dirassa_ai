<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'is_biof')) {
                $table->boolean('is_biof')->default(false)->after('track');
            }

            if (! Schema::hasColumn('students', 'preferred_language')) {
                $table->string('preferred_language', 10)->default('ar')->after('is_biof');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('students', 'preferred_language') ? 'preferred_language' : null,
                Schema::hasColumn('students', 'is_biof') ? 'is_biof' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
