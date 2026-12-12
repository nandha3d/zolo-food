<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rotating_menu_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('week_number');
            $table->unsignedTinyInteger('day_of_week');
            $table->string('meal_slot', 20);
            $table->string('meal_preference', 20);
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('meal_name', 150);
            $table->unsignedSmallInteger('calories_kcal')->default(450);
            $table->unsignedSmallInteger('protein_g')->default(35);
            $table->unsignedSmallInteger('carbs_g')->default(40);
            $table->unsignedSmallInteger('fat_g')->default(15);
            $table->unsignedTinyInteger('status')->default(5);
            $table->timestamps();

            $table->unique(['week_number', 'day_of_week', 'meal_slot', 'meal_preference'], 'rot_menu_slot_uidx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rotating_menu_schedules');
    }
};
