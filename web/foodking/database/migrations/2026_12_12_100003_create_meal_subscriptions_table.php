<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('sales_rep_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 30)->default('customer_portal');
            $table->string('google_form_response_id', 120)->nullable()->unique('meal_sub_gform_uidx');
            $table->boolean('is_trial')->default(false);
            $table->string('plan_code', 40)->default('weekly_7d');
            $table->string('plan_tier', 40)->default('Standard');
            $table->string('meal_preference', 30)->default('Non-Veg');
            $table->unsignedTinyInteger('meals_per_day')->default(1);
            $table->unsignedSmallInteger('duration_days')->default(7);
            $table->string('meal_slot', 40)->default('Lunch');
            $table->unsignedInteger('total_meals')->default(7);
            $table->unsignedInteger('meals_consumed')->default(0);
            $table->unsignedInteger('meals_remaining')->default(7);

            // Per-lead admin overrides (fall back to subscription_settings when null)
            $table->time('custom_lunch_cutoff')->nullable();
            $table->time('custom_dinner_cutoff')->nullable();
            $table->string('custom_delivery_window', 80)->nullable();
            $table->unsignedSmallInteger('custom_duration_days')->nullable();
            $table->unsignedInteger('custom_total_meals')->nullable();
            $table->decimal('custom_price_per_meal', 10, 2)->nullable();

            // Dual payment tracking (Existing Gateway + Admin UPI QR)
            $table->string('payment_method', 30)->default('upi_qr');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('payment_status', 30)->default('pending');
            $table->string('payment_reference', 120)->nullable();
            $table->string('utr_reference', 120)->nullable();
            $table->string('payment_proof_path', 255)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->text('delivery_address')->nullable();
            $table->string('latitude', 40)->nullable();
            $table->string('longitude', 40)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('lead');
            $table->timestamps();

            $table->index(['status', 'payment_status'], 'meal_sub_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_subscriptions');
    }
};
