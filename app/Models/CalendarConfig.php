<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarConfig extends Model
{
    protected $fillable = ['key', 'value', 'description'];
}
