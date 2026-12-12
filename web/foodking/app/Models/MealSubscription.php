<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MealSubscription extends Model
{
    protected $table = 'meal_subscriptions';

    protected $fillable = [
        'user_id',
        'branch_id',
        'sales_rep_id',
        'source',
        'google_form_response_id',
        'is_trial',
        'plan_code',
        'plan_tier',
        'meal_preference',
        'meals_per_day',
        'duration_days',
        'meal_slot',
        'total_meals',
        'meals_consumed',
        'meals_remaining',
        'custom_lunch_cutoff',
        'custom_dinner_cutoff',
        'custom_delivery_window',
        'custom_duration_days',
        'custom_total_meals',
        'custom_price_per_meal',
        'payment_method',
        'total_amount',
        'amount_paid',
        'payment_status',
        'payment_reference',
        'utr_reference',
        'payment_proof_path',
        'verified_by',
        'verified_at',
        'delivery_address',
        'latitude',
        'longitude',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'is_trial'              => 'boolean',
        'meals_per_day'         => 'integer',
        'duration_days'         => 'integer',
        'total_meals'           => 'integer',
        'meals_consumed'        => 'integer',
        'meals_remaining'       => 'integer',
        'custom_duration_days'  => 'integer',
        'custom_total_meals'    => 'integer',
        'custom_price_per_meal' => 'float',
        'total_amount'          => 'float',
        'amount_paid'           => 'float',
        'verified_at'           => 'datetime',
        'start_date'            => 'date:Y-m-d',
        'end_date'              => 'date:Y-m-d',
    ];

    protected $appends = ['payment_proof_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function healthProfile(): HasOne
    {
        return $this->hasOne(CustomerHealthProfile::class, 'user_id', 'user_id');
    }

    public function dailyDeliveries(): HasMany
    {
        return $this->hasMany(SubscriptionDailyDelivery::class, 'subscription_id');
    }

    public function skipRequests(): HasMany
    {
        return $this->hasMany(MealSkipRequest::class, 'subscription_id');
    }

    public function effectiveLunchCutoff(SubscriptionSetting $settings): string
    {
        return $this->custom_lunch_cutoff ?: $settings->lunch_cutoff_time;
    }

    public function effectiveDinnerCutoff(SubscriptionSetting $settings): string
    {
        return $this->custom_dinner_cutoff ?: $settings->dinner_cutoff_time;
    }

    public function hasAllergyOrMedicalFlag(): bool
    {
        return (bool) optional($this->healthProfile)->hasSafetyFlag();
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (empty($this->payment_proof_path)) {
            return null;
        }
        if (str_starts_with($this->payment_proof_path, 'http')) {
            return $this->payment_proof_path;
        }
        return asset('storage/' . ltrim($this->payment_proof_path, '/'));
    }
}
