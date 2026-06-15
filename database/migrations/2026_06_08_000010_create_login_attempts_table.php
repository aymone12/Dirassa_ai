<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191);
            $table->string('ip_address', 45);
            $table->string('user_agent', 500)->nullable();
            $table->boolean('was_successful');
            $table->timestamp('attempted_at')->useCurrent();

            $table->index(['email', 'attempted_at'], 'idx_login_attempts_email_time');
            $table->index(['ip_address', 'attempted_at'], 'idx_login_attempts_ip_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
