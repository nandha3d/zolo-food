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
        'driver_id',
        'delivery_address',
        'latitude',
        'longitude',
        'status',
        'allergy_flag',
        'delivered_at',
    ];

    protected $casts = [
        'delivery_date' => 'date:Y-m-d',
        'allergy_flag'  => 'boolean',
        'delivered_at'  => 'datetime',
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

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
