<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rotating_menu_schedules') && !Schema::hasColumn('rotating_menu_schedules', 'target_nutrition')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->json('target_nutrition')->nullable()->after('micronutrients');
            });
        }

        if (Schema::hasTable('subscription_daily_deliveries') && !Schema::hasColumn('subscription_daily_deliveries', 'target_nutrition')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                $table->json('target_nutrition')->nullable()->after('micronutrients');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rotating_menu_schedules') && Schema::hasColumn('rotating_menu_schedules', 'target_nutrition')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->dropColumn('target_nutrition');
            });
        }

        if (Schema::hasTable('subscription_daily_deliveries') && Schema::hasColumn('subscription_daily_deliveries', 'target_nutrition')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                $table->dropColumn('target_nutrition');
            });
        }
    }
};
