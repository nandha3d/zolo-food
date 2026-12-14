<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rotating_menu_schedules') && !Schema::hasColumn('rotating_menu_schedules', 'micronutrients')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->json('micronutrients')->nullable()->after('fiber_g');
            });
        }

        if (Schema::hasTable('subscription_daily_deliveries') && !Schema::hasColumn('subscription_daily_deliveries', 'micronutrients')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                $table->json('micronutrients')->nullable()->after('fiber_g');
            });
        }

        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (!Schema::hasColumn('items', 'calories_kcal')) {
                    $table->unsignedSmallInteger('calories_kcal')->nullable()->after('caution');
                }
                if (!Schema::hasColumn('items', 'protein_g')) {
                    $table->unsignedSmallInteger('protein_g')->nullable()->after('calories_kcal');
                }
                if (!Schema::hasColumn('items', 'carbs_g')) {
                    $table->unsignedSmallInteger('carbs_g')->nullable()->after('protein_g');
                }
                if (!Schema::hasColumn('items', 'fat_g')) {
                    $table->unsignedSmallInteger('fat_g')->nullable()->after('carbs_g');
                }
                if (!Schema::hasColumn('items', 'fiber_g')) {
                    $table->unsignedSmallInteger('fiber_g')->nullable()->after('fat_g');
                }
                if (!Schema::hasColumn('items', 'micronutrients')) {
                    $table->json('micronutrients')->nullable()->after('fiber_g');
                }
            });
        }

        // Backfill sensible baseline micronutrients on existing rotating menu dishes
        if (Schema::hasTable('rotating_menu_schedules')) {
            $menus = DB::table('rotating_menu_schedules')->whereNull('micronutrients')->get();
            foreach ($menus as $m) {
                $isNonVeg = $m->meal_preference === 'Non-Veg';
                $micros = json_encode([
                    'iron_mg'         => $isNonVeg ? 4.2 : 5.1,
                    'calcium_mg'      => $isNonVeg ? 140 : 210,
                    'potassium_mg'    => $isNonVeg ? 540 : 590,
                    'sodium_mg'       => $m->meal_slot === 'Dinner' ? 460 : 520,
                    'magnesium_mg'    => 95,
                    'zinc_mg'         => $isNonVeg ? 3.8 : 2.6,
                    'vitamin_c_mg'    => 28,
                    'vitamin_d_iu'    => $isNonVeg ? 120 : 80,
                    'vitamin_b12_mcg' => $isNonVeg ? 1.8 : 0.7,
                ]);
                DB::table('rotating_menu_schedules')->where('id', $m->id)->update(['micronutrients' => $micros]);
            }
        }

        if (Schema::hasTable('subscription_daily_deliveries')) {
            $deliveries = DB::table('subscription_daily_deliveries')
                ->whereNull('micronutrients')
                ->whereNotNull('rotating_menu_id')
                ->get();
            foreach ($deliveries as $d) {
                $m = DB::table('rotating_menu_schedules')->where('id', $d->rotating_menu_id)->first();
                if ($m && $m->micronutrients) {
                    DB::table('subscription_daily_deliveries')
                        ->where('id', $d->id)
                        ->update(['micronutrients' => $m->micronutrients]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rotating_menu_schedules') && Schema::hasColumn('rotating_menu_schedules', 'micronutrients')) {
            Schema::table('rotating_menu_schedules', function (Blueprint $table) {
                $table->dropColumn('micronutrients');
            });
        }

        if (Schema::hasTable('subscription_daily_deliveries') && Schema::hasColumn('subscription_daily_deliveries', 'micronutrients')) {
            Schema::table('subscription_daily_deliveries', function (Blueprint $table) {
                $table->dropColumn('micronutrients');
            });
        }

        if (Schema::hasTable('items')) {
            $cols = array_filter(
                ['calories_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'micronutrients'],
                fn ($c) => Schema::hasColumn('items', $c)
            );
            if ($cols) {
                Schema::table('items', function (Blueprint $table) use ($cols) {
                    $table->dropColumn($cols);
                });
            }
        }
    }
};
