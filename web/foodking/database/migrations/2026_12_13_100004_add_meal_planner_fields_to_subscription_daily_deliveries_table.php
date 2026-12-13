<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
            $table->unsignedBigInteger('rotating_menu_id')->nullable()->after('menu_item_id');
            $table->string('planned_meal_name', 500)->nullable()->after('rotating_menu_id');
            $table->string('meal_preference', 40)->nullable()->after('planned_meal_name');
            $table->unsignedSmallInteger('calories_kcal')->nullable()->after('meal_preference');
            $table->unsignedSmallInteger('protein_g')->nullable()->after('calories_kcal');
            $table->unsignedSmallInteger('carbs_g')->nullable()->after('protein_g');
            $table->unsignedSmallInteger('fat_g')->nullable()->after('carbs_g');
            $table->unsignedSmallInteger('fiber_g')->nullable()->after('fat_g');
            $table->string('customization_notes', 255)->nullable()->after('fiber_g');
            $table->boolean('is_customized')->default(false)->after('customization_notes');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'rotating_menu_id',
                'planned_meal_name',
                'meal_preference',
                'calories_kcal',
                'protein_g',
                'carbs_g',
                'fat_g',
                'fiber_g',
                'customization_notes',
                'is_customized',
            ]);
        });
    }
};
