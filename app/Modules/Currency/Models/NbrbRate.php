<?php

namespace App\Modules\Currency\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NbrbRate extends Model
{
    protected $fillable = [
        'currency_id',
        'rate',
        'official_rate',
        'rate_date',
    ];

    protected $casts = [
        'rate' =>'decimal:4',
        'official_rate' =>'decimal:4',
        'rate_date' =>'date',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
