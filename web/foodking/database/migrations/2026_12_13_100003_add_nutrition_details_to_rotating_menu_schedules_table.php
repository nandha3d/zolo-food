<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rotating_menu_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('fiber_g')->default(7)->after('fat_g');
            $table->text('ingredients_list')->nullable()->after('fiber_g');
            $table->string('dietary_tags', 255)->nullable()->after('ingredients_list');
            $table->string('prep_notes', 255)->nullable()->after('dietary_tags');
            $table->string('allergen_info', 255)->nullable()->after('prep_notes');
        });
    }

    public function down(): void
    {
        Schema::table('rotating_menu_schedules', function (Blueprint $table) {
            $table->dropColumn([
                'fiber_g',
                'ingredients_list',
                'dietary_tags',
                'prep_notes',
                'allergen_info',
            ]);
        });
    }
};
