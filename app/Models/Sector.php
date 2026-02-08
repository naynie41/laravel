<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'color', 'acronym', 'is_active', 'cluster_lead_id'];

    protected $casts = ['is_active' => 'boolean'];

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function clusterLead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cluster_lead_id');
    }
}
