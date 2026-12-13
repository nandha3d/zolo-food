<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscription_settings', function (Blueprint $table) {
            $table->decimal('trial_rate_per_meal', 10, 2)->default(250.00)->after('default_trial_price');
            $table->decimal('weekly_rate_per_meal', 10, 2)->default(220.00)->after('trial_rate_per_meal');
            $table->decimal('biweekly_rate_per_meal', 10, 2)->default(210.00)->after('weekly_rate_per_meal');
            $table->decimal('monthly_rate_per_meal', 10, 2)->default(200.00)->after('biweekly_rate_per_meal');
            $table->unsignedSmallInteger('slider_min_days')->default(1)->after('monthly_rate_per_meal');
            $table->unsignedSmallInteger('slider_max_days')->default(90)->after('slider_min_days');
            $table->unsignedSmallInteger('delivery_radius_km')->default(20)->after('slider_max_days');
            $table->string('support_phone')->nullable()->after('delivery_radius_km');
            $table->string('support_email')->nullable()->after('support_phone');
            $table->string('kitchen_address')->nullable()->after('support_email');
            $table->string('promo_banner_text')->nullable()->after('kitchen_address');
            $table->string('promo_code')->nullable()->after('promo_banner_text');
            $table->unsignedTinyInteger('promo_discount_percent')->default(15)->after('promo_code');
            $table->json('custom_plans_json')->nullable()->after('promo_discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_settings', function (Blueprint $table) {
            $table->dropColumn([
                'trial_rate_per_meal',
                'weekly_rate_per_meal',
                'biweekly_rate_per_meal',
                'monthly_rate_per_meal',
                'slider_min_days',
                'slider_max_days',
                'delivery_radius_km',
                'support_phone',
                'support_email',
                'kitchen_address',
                'promo_banner_text',
                'promo_code',
                'promo_discount_percent',
                'custom_plans_json',
            ]);
        });
    }
};
