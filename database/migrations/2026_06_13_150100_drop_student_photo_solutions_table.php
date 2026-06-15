<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('student_photo_solutions');
    }

    public function down(): void
    {
        if (Schema::hasTable('student_photo_solutions')) {
            return;
        }

        Schema::create('student_photo_solutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 80);
            $table->string('level', 50);
            $table->string('title')->nullable();
            $table->text('extracted_question')->nullable();
            $table->longText('model_answer')->nullable();
            $table->json('steps')->nullable();
            $table->json('detected_elements')->nullable();
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->string('original_image_path');
            $table->timestamps();

            $table->index(['student_id', 'created_at']);
        });
    }
};
