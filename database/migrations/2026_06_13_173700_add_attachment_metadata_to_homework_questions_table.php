<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homework_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('homework_questions', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('question');
            }

            if (! Schema::hasColumn('homework_questions', 'attachment_name')) {
                $table->string('attachment_name')->nullable()->after('attachment_path');
            }

            if (! Schema::hasColumn('homework_questions', 'attachment_mime')) {
                $table->string('attachment_mime', 120)->nullable()->after('attachment_name');
            }

            if (! Schema::hasColumn('homework_questions', 'attachment_excerpt')) {
                $table->text('attachment_excerpt')->nullable()->after('attachment_mime');
            }
        });
    }

    public function down(): void
    {
        Schema::table('homework_questions', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('homework_questions', 'attachment_excerpt') ? 'attachment_excerpt' : null,
                Schema::hasColumn('homework_questions', 'attachment_mime') ? 'attachment_mime' : null,
                Schema::hasColumn('homework_questions', 'attachment_name') ? 'attachment_name' : null,
                Schema::hasColumn('homework_questions', 'attachment_path') ? 'attachment_path' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
