<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->string('correction_pdf_url', 500)->nullable();
            $table->enum('level', ['BAC_PC'])->default('BAC_PC');
            $table->year('exam_year')->nullable();
            $table->enum('session', ['normale', 'rattrapage'])->nullable();
            $table->string('file_path')->nullable()->comment('Stored exam PDF path in private storage');
            $table->string('region', 100)->nullable()->comment('Moroccan region or national');
            $table->enum('exam_type', ['regionale', 'nationale', 'blanc']);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['level', 'exam_year'], 'idx_exams_level_year');
            $table->index('exam_type', 'idx_exams_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
