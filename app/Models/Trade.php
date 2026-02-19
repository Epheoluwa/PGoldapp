<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trade extends Model
{
    use HasFactory;

    public const TYPE_BUY = 'buy';
    public const TYPE_SELL = 'sell';

    protected $fillable = [
        'user_id',
        'type',
        'crypto_symbol',
        'amount_ngn',
        'amount_crypto',
        'rate_ngn_per_unit',
        'fee_ngn',
        'total_ngn',
    ];

    protected $casts = [
        'amount_ngn' => 'decimal:2',
        'amount_crypto' => 'decimal:12',
        'rate_ngn_per_unit' => 'decimal:2',
        'fee_ngn' => 'decimal:2',
        'total_ngn' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
