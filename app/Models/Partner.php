<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'acronym',
        'type',
        'status',
        'email',
        'phone',
        'address',
        'logo_path',
        'assigned_line_ministry_id',
    ];

    public function scopeMDAs($query)
    {
        return $query->where('type', 'MDA');
    }

    public function scopeUnassigned($query)
    {
        return $query->whereNull('assigned_line_ministry_id')->where('type', '!=', 'MDA');
    }

    public function assignedLineMinistry(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assigned_line_ministry_id');
    }

    public function lineMinistryAssignments(): HasMany
    {
        return $this->hasMany(PartnerLineMinistryAssignment::class, 'partner_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'partner_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'organization_partner_id');
    }

    public function primaryUser(): ?User
    {
        return $this->users()->first();
    }
}
