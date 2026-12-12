<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_skip_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('meal_subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('skip_date');
            $table->string('meal_slot', 20);
            $table->string('reason', 191)->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->boolean('approved_by_cutoff')->default(true);
            $table->timestamps();

            $table->index(['subscription_id', 'skip_date'], 'meal_skip_sub_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_skip_requests');
    }
};
