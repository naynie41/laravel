<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerLineMinistryAssignment extends Model
{
    protected $fillable = [
        'partner_id',
        'line_ministry_id',
        'assigned_by',
        'assigned_at',
        'is_active',
        'assignment_reason',
        'notes',
        'unassigned_at',
        'unassigned_by',
        'unassignment_reason',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'unassigned_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function lineMinistry(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'line_ministry_id');
    }

    public function unassign(?int $userId, string $reason): void
    {
        $this->update([
            'is_active' => false,
            'unassigned_at' => now(),
            'unassigned_by' => $userId,
            'unassignment_reason' => $reason,
        ]);
    }
}
