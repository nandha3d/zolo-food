<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealSkipRequest extends Model
{
    protected $table = 'meal_skip_requests';

    protected $fillable = [
        'subscription_id',
        'user_id',
        'skip_date',
        'meal_slot',
        'reason',
        'requested_at',
        'approved_by_cutoff',
    ];

    protected $casts = [
        'skip_date'          => 'date:Y-m-d',
        'requested_at'       => 'datetime',
        'approved_by_cutoff' => 'boolean',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(MealSubscription::class, 'subscription_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
