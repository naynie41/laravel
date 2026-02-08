<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityBeneficiary extends Model
{
    protected $fillable = [
        'activity_id',
        'lga_id',
        'is_target',
        'male_children_0_5',
        'female_children_0_5',
        'male_children_6_17',
        'female_children_6_17',
        'male_adults',
        'female_adults',
        'male_elderly',
        'female_elderly',
        'persons_with_disabilities',
        'pregnant_lactating_women',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }
}
