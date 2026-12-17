<?php

namespace App\Modules\Currency\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BvfbTrade extends Model
{
    protected $fillable = [
        'currency_id',
        'avg_rate',
        'change_byn',
        'change_percent',
        'trade_date',
    ];

    protected $casts = [
        'avg_rate' => 'decimal:4',
        'change_byn' => 'decimal:4',
        'change_percent' => 'decimal:4',
        'trade_date' => 'date',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
