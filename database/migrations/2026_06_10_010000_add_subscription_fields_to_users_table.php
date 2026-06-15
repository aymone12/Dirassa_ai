<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('subscription_plan', ['free', 'pro', 'premium', 'famille'])->default('free')->after('preferred_language');
            $table->enum('subscription_status', ['active', 'cancelled', 'expired', 'pending'])->default('active')->after('subscription_plan');
            $table->timestamp('subscription_expires_at')->nullable()->after('subscription_status');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('plan', ['pro', 'premium', 'famille']);
            $table->unsignedInteger('amount_mad');
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
            $table->string('payment_method', 50)->default('card');
            $table->string('transaction_id')->nullable()->unique();
            $table->string('card_last_four', 4)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['subscription_plan', 'subscription_status', 'subscription_expires_at']);
        });
    }
};
