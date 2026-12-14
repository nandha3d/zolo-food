<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionDailyDelivery extends Model
{
    protected $table = 'subscription_daily_deliveries';

    protected $fillable = [
        'subscription_id',
        'user_id',
        'delivery_date',
        'meal_slot',
        'menu_item_id',
        'rotating_menu_id',
        'planned_meal_name',
        'recipe_items',
        'meal_preference',
        'calories_kcal',
        'protein_g',
        'carbs_g',
        'fat_g',
        'fiber_g',
        'micronutrients',
        'target_nutrition',
        'customization_notes',
        'is_customized',
        'driver_id',
        'delivery_address',
        'latitude',
        'longitude',
        'status',
        'allergy_flag',
        'delivered_at',
    ];

    protected $casts = [
        'delivery_date'    => 'date:Y-m-d',
        'rotating_menu_id' => 'integer',
        'calories_kcal'    => 'integer',
        'protein_g'        => 'integer',
        'carbs_g'          => 'integer',
        'fat_g'            => 'integer',
        'fiber_g'          => 'integer',
        'micronutrients'   => 'array',
        'target_nutrition' => 'array',
        'recipe_items'     => 'array',
        'is_customized'    => 'boolean',
        'allergy_flag'     => 'boolean',
        'delivered_at'     => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(MealSubscription::class, 'subscription_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'menu_item_id');
    }

    public function rotatingMenu(): BelongsTo
    {
        return $this->belongsTo(RotatingMenuSchedule::class, 'rotating_menu_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
