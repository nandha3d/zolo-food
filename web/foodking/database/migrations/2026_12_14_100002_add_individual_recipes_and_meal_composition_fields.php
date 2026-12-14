<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (!Schema::hasColumn('items', 'is_recipe')) {
                    $table->boolean('is_recipe')->default(false)->after('fiber_g');
                }
                if (!Schema::hasColumn('items', 'recipe_role')) {
                    $table->string('recipe_role', 30)->nullable()->after('is_recipe');
                }
                if (!Schema::hasColumn('items', 'serving_size')) {
                    $table->string('serving_size', 60)->nullable()->after('recipe_role');
                }
            });
        }

        if (Schema::hasTable('rotating_menu_schedules')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('rotating_menu_schedules', 'recipe_items')) {
                    $table->json('recipe_items')->nullable()->after('meal_name');
                }
            });
        }

        if (Schema::hasTable('subscription_daily_deliveries')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                if (!Schema::hasColumn('subscription_daily_deliveries', 'recipe_items')) {
                    $table->json('recipe_items')->nullable()->after('planned_meal_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subscription_daily_deliveries') && Schema::hasColumn('subscription_daily_deliveries', 'recipe_items')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                $table->dropColumn('recipe_items');
            });
        }

        if (Schema::hasTable('rotating_menu_schedules') && Schema::hasColumn('rotating_menu_schedules', 'recipe_items')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->dropColumn('recipe_items');
            });
        }

        if (Schema::hasTable('items')) {
            $cols = array_values(array_filter(
                ['is_recipe', 'recipe_role', 'serving_size'],
                fn ($c) => Schema::hasColumn('items', $c)
            ));
            if ($cols) {
                Schema::table('items', function (Blueprint $table) use ($cols) {
                    $table->dropColumn($cols);
                });
            }
        }
    }
};
