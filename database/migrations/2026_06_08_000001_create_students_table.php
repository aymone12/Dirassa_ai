<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name', 100);
            $table->string('school', 150)->nullable();
            $table->enum('level', ['BAC_PC'])->default('BAC_PC');
            $table->string('city', 100)->nullable();
            $table->string('parent_name', 100)->nullable();
            $table->string('parent_phone', 20)->nullable();
            $table->string('parent_email', 150)->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_url')->nullable();
            $table->unsignedTinyInteger('profile_complete_percent')->default(0);
            $table->boolean('is_profile_complete')->default(false);
            $table->timestamps();

            $table->index('level', 'idx_students_level');
            $table->index('city', 'idx_students_city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
