<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityDynamicData extends Model
{
    protected $fillable = ['activity_id', 'field_name', 'field_value'];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
