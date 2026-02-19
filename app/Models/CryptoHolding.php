<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoHolding extends Model
{
    use HasFactory;

    public const SYMBOL_BTC = 'btc';
    public const SYMBOL_ETH = 'eth';
    public const SYMBOL_USDT = 'usdt';

    public const SUPPORTED_SYMBOLS = [self::SYMBOL_BTC, self::SYMBOL_ETH, self::SYMBOL_USDT];

    protected $fillable = ['user_id', 'symbol', 'balance'];

    protected $casts = [
        'balance' => 'decimal:12',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
