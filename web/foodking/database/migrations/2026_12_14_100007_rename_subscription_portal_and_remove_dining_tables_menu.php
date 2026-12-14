<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        // Completely hide Dining Tables and Subscribers menus from Admin sidebar
        DB::table('menus')
            ->whereIn('url', ['dining-tables', 'subscribers'])
            ->update([
                'status'     => 0,
                'priority'   => 999,
                'updated_at' => now(),
            ]);

        // Place Subscription Portal right after Items in the top section
        DB::table('menus')
            ->where('url', 'dashboard')
            ->update(['priority' => 5, 'status' => 1, 'updated_at' => now()]);

        DB::table('menus')
            ->where('url', 'items')
            ->update(['priority' => 10, 'status' => 1, 'updated_at' => now()]);

        DB::table('menus')
            ->where('url', 'meal-subscriptions')
            ->update([
                'name'       => 'Subscription Portal',
                'language'   => 'meal_subscriptions',
                'parent'     => 0,
                'priority'   => 15,
                'status'     => 1,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')
            ->where('url', 'meal-subscriptions')
            ->update(['name' => 'Meal Subscriptions', 'updated_at' => now()]);
    }
};
