<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityTypeField extends Model
{
    protected $fillable = [
        'activity_type',
        'field_name',
        'field_type',
        'label',
        'options',
        'required',
        'display_order',
    ];

    protected $casts = ['required' => 'boolean'];
}
