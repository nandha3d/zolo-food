<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerHealthProfile extends Model
{
    protected $table = 'customer_health_profiles';

    protected $fillable = [
        'user_id',
        'age',
        'gender',
        'fitness_goal',
        'height_weight_raw',
        'height_cm',
        'weight_kg',
        'allergies_avoid',
        'medical_conditions',
        'dietitian_notes',
    ];

    protected $casts = [
        'age'       => 'integer',
        'height_cm' => 'float',
        'weight_kg' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasSafetyFlag(): bool
    {
        $allergy = trim((string) ($this->allergies_avoid ?? ''));
        $medical = trim((string) ($this->medical_conditions ?? ''));
        $noneValues = ['', 'none', 'nil', 'no', 'n/a', 'na', 'nothing'];

        $hasAllergy = !in_array(strtolower($allergy), $noneValues, true);
        $hasMedical = !in_array(strtolower($medical), $noneValues, true);

        return $hasAllergy || $hasMedical;
    }
}
