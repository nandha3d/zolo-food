<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RotatingMenuSchedule extends Model
{
    protected $table = 'rotating_menu_schedules';

    protected $fillable = [
        'week_number',
        'day_of_week',
        'meal_slot',
        'meal_preference',
        'goal_type',
        'item_id',
        'meal_name',
        'recipe_items',
        'calories_kcal',
        'protein_g',
        'carbs_g',
        'fat_g',
        'fiber_g',
        'micronutrients',
        'target_nutrition',
        'ingredients_list',
        'dietary_tags',
        'prep_notes',
        'allergen_info',
        'status',
    ];

    protected $casts = [
        'week_number'    => 'integer',
        'day_of_week'    => 'integer',
        'calories_kcal'  => 'integer',
        'protein_g'      => 'integer',
        'carbs_g'        => 'integer',
        'fat_g'          => 'integer',
        'fiber_g'        => 'integer',
        'micronutrients'   => 'array',
        'target_nutrition' => 'array',
        'recipe_items'     => 'array',
        'status'         => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
