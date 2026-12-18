<?php

namespace App\Modules\Currency\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankRate extends Model
{
    protected $fillable = [
        'currency_id',
        'bank_name',
        'address',
        'city',
        'url',
        'buy_rate',
        'sell_rate',
    ];

    protected $casts = [
        'buy_rate' => 'decimal:4',
        'sell_rate' => 'decimal:4',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
