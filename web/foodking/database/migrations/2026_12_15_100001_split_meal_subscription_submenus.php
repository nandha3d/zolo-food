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

        // Hide legacy standalone rows and dining-tables / subscribers
        DB::table('menus')
            ->whereIn('url', [
                'dining-tables',
                'subscribers',
                'meal-subscriptions',
                'meal-subscriptions/leads',
                'meal-subscriptions/subscribers',
                'meal-subscriptions/kitchen',
                'meal-subscriptions/meal-planning',
                'meal-subscriptions/plans',
            ])
            ->update([
                'status'     => 0,
                'priority'   => 999,
                'updated_at' => now(),
            ]);

        DB::table('menus')
            ->where('language', 'meal_subscriptions')
            ->where('url', '#')
            ->update([
                'status'     => 0,
                'priority'   => 999,
                'updated_at' => now(),
            ]);

        DB::table('menus')
            ->where('url', 'dashboard')
            ->update(['priority' => 5, 'status' => 1, 'updated_at' => now()]);

        DB::table('menus')
            ->where('url', 'items')
            ->update(['priority' => 10, 'status' => 1, 'updated_at' => now()]);

        // Insert parent group and 5 children consecutively so MenuService numericToAssociativeArrayBuilder links them
        $now = now();
        $parentId = DB::table('menus')->insertGetId([
            'name'       => 'Meal Subscriptions',
            'language'   => 'meal_subscriptions',
            'url'        => '#',
            'icon'       => 'lab lab-reserve-line',
            'status'     => 1,
            'parent'     => 0,
            'priority'   => 15,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('menus')->insert([
            [
                'name'       => 'New Leads (CRM)',
                'language'   => 'meal_subscription_leads',
                'url'        => 'meal-subscriptions/leads',
                'icon'       => 'fa-solid fa-user-plus',
                'status'     => 1,
                'parent'     => $parentId,
                'priority'   => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Active Subscribers',
                'language'   => 'meal_subscription_subscribers',
                'url'        => 'meal-subscriptions/subscribers',
                'icon'       => 'fa-solid fa-users',
                'status'     => 1,
                'parent'     => $parentId,
                'priority'   => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Kitchen Dashboard',
                'language'   => 'meal_subscription_kitchen',
                'url'        => 'meal-subscriptions/kitchen',
                'icon'       => 'fa-solid fa-fire-burner',
                'status'     => 1,
                'parent'     => $parentId,
                'priority'   => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Meal Planning',
                'language'   => 'meal_subscription_planning',
                'url'        => 'meal-subscriptions/meal-planning',
                'icon'       => 'fa-regular fa-calendar-days',
                'status'     => 1,
                'parent'     => $parentId,
                'priority'   => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Subscription Plans',
                'language'   => 'meal_subscription_plans',
                'url'        => 'meal-subscriptions/plans',
                'icon'       => 'fa-solid fa-sliders',
                'status'     => 1,
                'parent'     => $parentId,
                'priority'   => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')
            ->whereIn('url', [
                'meal-subscriptions/leads',
                'meal-subscriptions/subscribers',
                'meal-subscriptions/kitchen',
                'meal-subscriptions/meal-planning',
                'meal-subscriptions/plans',
            ])
            ->delete();

        DB::table('menus')
            ->where('language', 'meal_subscriptions')
            ->where('url', '#')
            ->delete();

        DB::table('menus')
            ->where('url', 'meal-subscriptions')
            ->update(['status' => 1, 'priority' => 15, 'updated_at' => now()]);
    }
};
