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
        'delivery_days_mask',
        'upi_id',
        'upi_qr_image_path',
        'webhook_secret',
        'updated_by',
    ];

    protected $casts = [
        'default_trial_days'  => 'integer',
        'default_trial_meals' => 'integer',
        'default_trial_price' => 'float',
    ];

    protected $appends = ['upi_qr_url'];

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
}
