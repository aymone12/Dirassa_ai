<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_path');
            $table->enum('type', ['cours', 'exercice', 'résumé', 'annale']);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();

            $table->index('student_id', 'idx_student_documents_student');
            $table->index('course_id', 'idx_student_documents_course');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
    }
};
