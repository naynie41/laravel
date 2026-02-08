<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'partner_id',
        'activity_code',
        'title',
        'description',
        'sector_id',
        'state_id',
        'activity_type',
        'start_date',
        'end_date',
        'status',
        'total_budget',
        'funding_status',
        'security_level',
        'latitude',
        'longitude',
        'location_description',
        'is_collaborative',
        'activity_plan_path',
        'completion_report_path',
        'beneficiaries_file_path',
        'beneficiaries_reached',
        'created_by',
        'created_by_user_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function scopeForPartner($query, int $partnerId)
    {
        return $query->where(function ($q) use ($partnerId) {
            $q->where('partner_id', $partnerId)
                ->orWhereHas('collaborators', fn ($c) => $c->where('partners.id', $partnerId));
        });
    }

    public function scopeOngoing($query)
    {
        return $query->where('status', 'ongoing');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function getTotalBudgetNairaAttribute(): ?string
    {
        if ($this->total_budget === null) {
            return null;
        }
        return '₦' . number_format($this->total_budget / 100, 2);
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->start_date?->isFuture() ?? false;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lgas(): BelongsToMany
    {
        return $this->belongsToMany(Lga::class, 'activity_lga')
            ->withPivot('target_beneficiaries', 'beneficiaries_reached');
    }

    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'activity_partner')->withPivot('invited_at');
    }

    public function activityBeneficiaries(): HasMany
    {
        return $this->hasMany(ActivityBeneficiary::class);
    }

    public function activityDocuments(): HasMany
    {
        return $this->hasMany(ActivityDocument::class);
    }

    public function dynamicData(): HasMany
    {
        return $this->hasMany(ActivityDynamicData::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
