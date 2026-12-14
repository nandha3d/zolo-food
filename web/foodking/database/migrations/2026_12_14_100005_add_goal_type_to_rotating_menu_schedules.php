<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rotating_menu_schedules', 'goal_type')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->string('goal_type', 40)->default('high_protein')->after('meal_preference');
            });

            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                try {
                    $table->dropUnique('rot_menu_slot_uidx');
                } catch (\Throwable $e) {
                    // Index may not exist on fresh/altered schemas
                }
                $table->unique(
                    ['week_number', 'day_of_week', 'meal_slot', 'meal_preference', 'goal_type'],
                    'rot_menu_goal_slot_uidx'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rotating_menu_schedules', 'goal_type')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                try {
                    $table->dropUnique('rot_menu_goal_slot_uidx');
                } catch (\Throwable $e) {
                }
                $table->dropColumn('goal_type');
                $table->unique(['week_number', 'day_of_week', 'meal_slot', 'meal_preference'], 'rot_menu_slot_uidx');
            });
        }
    }
};
