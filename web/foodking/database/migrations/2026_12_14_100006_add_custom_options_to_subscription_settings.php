<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('subscription_settings', 'custom_options_json')) {
            Schema::table('subscription_settings', function (Blueprint $table) {
                $table->json('custom_options_json')->nullable()->after('custom_plans_json');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('subscription_settings', 'custom_options_json')) {
            Schema::table('subscription_settings', function (Blueprint $table) {
                $table->dropColumn('custom_options_json');
            });
        }
    }
};
