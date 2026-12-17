<?php

namespace App\Modules\Currency\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    Public $timestamps = false;
    protected $fillable = ['abbreviation', 'code', 'name', 'scale'];
}
