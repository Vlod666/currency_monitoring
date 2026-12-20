<?php

namespace App\Modules\Currency\Models;

use Illuminate\Database\Eloquent\Model;

class CurrencySubscriber extends Model
{
    protected $fillable = ['chat_id', 'username', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
