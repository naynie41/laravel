<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'partner_id',
        'report_code',
        'report_period',
        'report_type',
        'year',
        'quarter',
        'month',
        'submission_date',
        'due_date',
        'status',
        'report_file_path',
        'report_data',
        'activities_count',
        'total_beneficiaries',
        'comments',
        'reviewed_by',
        'reviewed_at',
        'created_by',
    ];

    protected $casts = [
        'submission_date' => 'date',
        'due_date' => 'date',
        'reviewed_at' => 'datetime',
        'report_data' => 'array',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
