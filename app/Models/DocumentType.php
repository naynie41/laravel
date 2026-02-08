<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'is_active', 'display_order'];

    protected $casts = ['is_active' => 'boolean'];
}
