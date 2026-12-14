<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('items', 'cost_price')) {
            Schema::table('items', function (Blueprint $table) {
                $table->decimal('cost_price', 10, 2)->nullable()->after('price');
            });

            DB::table('items')
                ->where('is_recipe', true)
                ->whereNull('cost_price')
                ->update(['cost_price' => DB::raw('ROUND(COALESCE(price, 0) * 0.45, 0)')]);
        }

        if (Schema::hasTable('menus')) {
            // Hide Dining Tables and Subscribers from the admin sidebar
            DB::table('menus')
                ->whereIn('url', ['dining-tables', 'subscribers'])
                ->update(['status' => 0, 'updated_at' => now()]);

            // Ensure top-section order: Dashboard (5) -> Items (10) -> Meal Subscriptions (15)
            DB::table('menus')
                ->where('url', 'dashboard')
                ->update(['priority' => 5, 'status' => 1, 'updated_at' => now()]);

            DB::table('menus')
                ->where('url', 'items')
                ->update(['priority' => 10, 'status' => 1, 'updated_at' => now()]);

            $existingSub = DB::table('menus')->where('url', 'meal-subscriptions')->first();
            if ($existingSub) {
                DB::table('menus')
                    ->where('url', 'meal-subscriptions')
                    ->update([
                        'name'       => 'Meal Subscriptions',
                        'language'   => 'meal_subscriptions',
                        'parent'     => 0,
                        'priority'   => 15,
                        'status'     => 1,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('items', 'cost_price')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('cost_price');
            });
        }

        if (Schema::hasTable('menus')) {
            DB::table('menus')
                ->whereIn('url', ['dining-tables', 'subscribers'])
                ->update(['status' => 1, 'updated_at' => now()]);
        }
    }
};
