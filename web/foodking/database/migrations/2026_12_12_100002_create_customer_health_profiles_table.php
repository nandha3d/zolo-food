<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('gender', 40)->nullable();
            $table->string('fitness_goal', 120)->nullable();
            $table->string('height_weight_raw', 120)->nullable();
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->text('allergies_avoid')->nullable();
            $table->string('medical_conditions', 191)->nullable();
            $table->text('dietitian_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_health_profiles');
    }
};
