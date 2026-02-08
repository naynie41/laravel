<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $fillable = ['name', 'type', 'color', 'is_active', 'allowed_transitions', 'display_order'];

    protected $casts = ['is_active' => 'boolean', 'allowed_transitions' => 'array'];
}
