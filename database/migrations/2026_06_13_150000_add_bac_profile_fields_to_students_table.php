<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'bac_year')) {
                $table->unsignedTinyInteger('bac_year')->default(2)->after('level');
            }

            if (! Schema::hasColumn('students', 'track')) {
                $table->string('track', 80)->default('sciences_physiques')->after('bac_year');
            }

            if (! Schema::hasColumn('students', 'selected_subjects')) {
                $table->json('selected_subjects')->nullable()->after('track');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('students', 'selected_subjects') ? 'selected_subjects' : null,
                Schema::hasColumn('students', 'track') ? 'track' : null,
                Schema::hasColumn('students', 'bac_year') ? 'bac_year' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
