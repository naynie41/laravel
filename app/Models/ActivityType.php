<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityType extends Model
{
    protected $table = 'activity_types';

    protected $fillable = ['name', 'slug', 'is_active', 'display_order'];

    protected $casts = ['is_active' => 'boolean'];
}
