<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentType extends Model
{
    protected $table = 'assessment_types';

    protected $fillable = ['name', 'slug', 'is_active', 'display_order'];

    protected $casts = ['is_active' => 'boolean'];
}
