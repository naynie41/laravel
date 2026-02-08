<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityInvitation extends Model
{
    protected $fillable = [
        'activity_id',
        'partner_id',
        'invited_by',
        'status',
        'responded_at',
    ];

    protected $casts = ['responded_at' => 'datetime'];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
