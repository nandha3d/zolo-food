<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->time('lunch_cutoff_time')->default('09:30:00');
            $table->time('dinner_cutoff_time')->default('16:00:00');
            $table->string('lunch_delivery_window', 80)->default('12:00 PM - 2:00 PM');
            $table->string('dinner_delivery_window', 80)->default('7:00 PM - 9:00 PM');
            $table->unsignedInteger('default_trial_days')->default(4);
            $table->unsignedInteger('default_trial_meals')->default(4);
            $table->decimal('default_trial_price', 12, 2)->default(1000.00);
            $table->string('delivery_days_mask', 30)->default('1,2,3,4,5,6');
            $table->string('upi_id', 120)->nullable();
            $table->string('upi_qr_image_path', 255)->nullable();
            $table->string('webhook_secret', 120)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_settings');
    }
};
