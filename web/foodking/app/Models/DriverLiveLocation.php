<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverLiveLocation extends Model
{
    protected $table = 'driver_live_locations';

    protected $fillable = [
        'driver_id',
        'latitude',
        'longitude',
        'heading',
        'speed_kmh',
        'active_order_id',
        'active_delivery_id',
    ];

    protected $casts = [
        'driver_id'          => 'integer',
        'latitude'           => 'float',
        'longitude'          => 'float',
        'heading'            => 'float',
        'speed_kmh'          => 'float',
        'active_order_id'    => 'integer',
        'active_delivery_id' => 'integer',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
