<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_daily_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('meal_subscriptions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('delivery_date');
            $table->string('meal_slot', 20);
            $table->foreignId('menu_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('delivery_address')->nullable();
            $table->string('latitude', 40)->nullable();
            $table->string('longitude', 40)->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->boolean('allergy_flag')->default(false);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['subscription_id', 'delivery_date', 'meal_slot'], 'sub_daily_slot_uidx');
            $table->index(['delivery_date', 'meal_slot', 'status'], 'sub_daily_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_daily_deliveries');
    }
};
