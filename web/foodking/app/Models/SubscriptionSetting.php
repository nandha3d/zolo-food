<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionSetting extends Model
{
    protected $table = 'subscription_settings';

    protected $fillable = [
        'branch_id',
        'lunch_cutoff_time',
        'dinner_cutoff_time',
        'lunch_delivery_window',
        'dinner_delivery_window',
        'default_trial_days',
        'default_trial_meals',
        'default_trial_price',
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
        'custom_options_json',
        'delivery_days_mask',
        'upi_id',
        'upi_qr_image_path',
        'webhook_secret',
        'updated_by',
    ];

    protected $casts = [
        'default_trial_days'     => 'integer',
        'default_trial_meals'    => 'integer',
        'default_trial_price'    => 'float',
        'trial_rate_per_meal'    => 'float',
        'weekly_rate_per_meal'   => 'float',
        'biweekly_rate_per_meal' => 'float',
        'monthly_rate_per_meal'  => 'float',
        'slider_min_days'        => 'integer',
        'slider_max_days'        => 'integer',
        'delivery_radius_km'     => 'integer',
        'promo_discount_percent' => 'integer',
        'custom_plans_json'      => 'array',
        'custom_options_json'    => 'array',
    ];

    protected $appends = ['upi_qr_url', 'plans_catalog', 'form_options'];

    public function getFormOptionsAttribute(): array
    {
        $defaults = [
            'fitness_goals' => [
                'Weight Loss',
                'Hitting my daily protein requirement',
                'Eating Healthy',
                'Gaining weight / Bulking',
            ],
            'genders' => [
                'MALE',
                'FEMALE',
                'PREFER NOT TO SAY',
            ],
            'meal_preferences' => [
                'Non-Veg',
                'Veg',
                'Both',
            ],
            'medical_conditions' => [
                'Nothing',
                'Diabetes (Sugar)',
                'Thyroid Issues',
                'Blood Pressure (High/Low)',
                'Lactose Intolerance / Milk Allergy',
                'Gastric / Acidity / Ulcer Problems',
            ],
            'allergies' => [
                'None',
                'Nuts',
                'Milk / Dairy',
                'Gluten',
                'Seafood',
                'Eggs',
                'Spicy Foods',
            ],
        ];

        $saved = is_array($this->custom_options_json) ? $this->custom_options_json : [];
        $merged = [];
        foreach ($defaults as $key => $baseList) {
            $combined = $baseList;
            if (!empty($saved[$key]) && is_array($saved[$key])) {
                foreach ($saved[$key] as $item) {
                    $trimmed = trim((string) $item);
                    if ($trimmed !== '' && !in_array($trimmed, $combined, true)) {
                        $combined[] = $trimmed;
                    }
                }
            }
            $merged[$key] = array_values($combined);
        }
        return $merged;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getUpiQrUrlAttribute(): ?string
    {
        if (empty($this->upi_qr_image_path)) {
            return null;
        }
        if (str_starts_with($this->upi_qr_image_path, 'http')) {
            return $this->upi_qr_image_path;
        }
        return asset('storage/' . ltrim($this->upi_qr_image_path, '/'));
    }

    public function getPlansCatalogAttribute(): array
    {
        return $this->getPlansCatalog();
    }

    public function getPlansCatalog(): array
    {
        $custom = $this->custom_plans_json;
        if (is_array($custom) && count($custom) > 0) {
            return array_values(array_filter(array_map(function ($plan) {
                if (!is_array($plan)) {
                    return null;
                }
                return [
                    'code'                      => (string) ($plan['code'] ?? 'custom'),
                    'name'                      => (string) ($plan['name'] ?? 'Custom Plan'),
                    'subtitle'                  => (string) ($plan['subtitle'] ?? 'Flexible healthy meals'),
                    'badge'                     => (string) ($plan['badge'] ?? 'Plan'),
                    'is_trial'                  => (bool) ($plan['is_trial'] ?? false),
                    'enabled'                   => array_key_exists('enabled', $plan) ? (bool) $plan['enabled'] : true,
                    'days'                      => max(1, (int) ($plan['days'] ?? $plan['default_days'] ?? 7)),
                    'min_days'                  => max(1, (int) ($plan['min_days'] ?? 1)),
                    'max_days'                  => max(1, (int) ($plan['max_days'] ?? 90)),
                    'rate_per_meal'             => (float) ($plan['rate_per_meal'] ?? 220),
                    'veg_rate_per_meal'         => isset($plan['veg_rate_per_meal']) && $plan['veg_rate_per_meal'] !== '' && $plan['veg_rate_per_meal'] !== null ? (float) $plan['veg_rate_per_meal'] : null,
                    'two_meal_discount_percent' => max(0, min(50, (float) ($plan['two_meal_discount_percent'] ?? 0))),
                    'allowed_slots'             => (string) ($plan['allowed_slots'] ?? 'all'),
                    'default_goal_type'         => (string) ($plan['default_goal_type'] ?? ''),
                    'features'                  => is_array($plan['features'] ?? null) ? $plan['features'] : [],
                ];
            }, $custom)));
        }

        return $this->defaultPlansCatalog();
    }

    public function defaultPlansCatalog(): array
    {
        $trialRate = (float) ($this->trial_rate_per_meal ?: (
            $this->default_trial_meals > 0
                ? round($this->default_trial_price / $this->default_trial_meals, 2)
                : 250
        ));

        return [
            [
                'code'                      => 'trial',
                'name'                      => 'Trial Plan',
                'subtitle'                  => 'Taste FitPanther before committing',
                'badge'                     => 'Starter',
                'is_trial'                  => true,
                'enabled'                   => true,
                'days'                      => max(1, (int) ($this->default_trial_days ?: 4)),
                'min_days'                  => 1,
                'max_days'                  => 6,
                'rate_per_meal'             => $trialRate,
                'veg_rate_per_meal'         => max(1, $trialRate - 20),
                'two_meal_discount_percent' => 0,
                'allowed_slots'             => 'all',
                'default_goal_type'         => '',
                'features'                  => ['4-week rotating menu', 'Flexible slot skip', 'Custom diet notes'],
            ],
            [
                'code'                      => 'weekly_7d',
                'name'                      => 'Weekly Plan',
                'subtitle'                  => 'Flexible routine • Free chilled delivery',
                'badge'                     => 'Flexible',
                'is_trial'                  => false,
                'enabled'                   => true,
                'days'                      => 7,
                'min_days'                  => 5,
                'max_days'                  => 13,
                'rate_per_meal'             => (float) ($this->weekly_rate_per_meal ?: 220),
                'veg_rate_per_meal'         => max(1, (float) ($this->weekly_rate_per_meal ?: 220) - 20),
                'two_meal_discount_percent' => 5,
                'allowed_slots'             => 'all',
                'default_goal_type'         => '',
                'features'                  => ['Save ₹30/meal vs trial', 'Chilled Erode delivery', 'Swap Lunch/Dinner'],
            ],
            [
                'code'                      => 'biweekly_14d',
                'name'                      => '2-Week Plan',
                'subtitle'                  => 'Momentum builder • Macro-tracked prep',
                'badge'                     => 'Popular',
                'is_trial'                  => false,
                'enabled'                   => true,
                'days'                      => 14,
                'min_days'                  => 14,
                'max_days'                  => 23,
                'rate_per_meal'             => (float) ($this->biweekly_rate_per_meal ?: 210),
                'veg_rate_per_meal'         => max(1, (float) ($this->biweekly_rate_per_meal ?: 210) - 20),
                'two_meal_discount_percent' => 8,
                'allowed_slots'             => 'all',
                'default_goal_type'         => '',
                'features'                  => ['Save ₹40/meal vs trial', 'Priority kitchen slot', 'Nutritionist notes'],
            ],
            [
                'code'                      => 'monthly_30d',
                'name'                      => 'Monthly Plan',
                'subtitle'                  => 'Maximum savings • Complete transformation',
                'badge'                     => 'Best Value',
                'is_trial'                  => false,
                'enabled'                   => true,
                'days'                      => 30,
                'min_days'                  => 1,
                'max_days'                  => max(30, (int) ($this->slider_max_days ?: 90)),
                'rate_per_meal'             => (float) ($this->monthly_rate_per_meal ?: 200),
                'veg_rate_per_meal'         => max(1, (float) ($this->monthly_rate_per_meal ?: 200) - 20),
                'two_meal_discount_percent' => 10,
                'allowed_slots'             => 'all',
                'default_goal_type'         => '',
                'features'                  => ['Save ₹50/meal vs trial', 'Pause & resume anytime', 'Dedicated support'],
            ],
        ];
    }
}
