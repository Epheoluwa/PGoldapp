<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Supported cryptocurrencies (CoinGecko IDs)
    |--------------------------------------------------------------------------
    */
    'crypto' => [
        'btc' => 'bitcoin',
        'eth' => 'ethereum',
        'usdt' => 'tether',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fee structure (percentage of transaction amount)
    |--------------------------------------------------------------------------
    | Applied on both buy and sell. Fee is calculated on the Naira amount.
    */
    'fee_percentage' => (float) env('TRADING_FEE_PERCENTAGE', 1.0),

    /*
    |--------------------------------------------------------------------------
    | Minimum transaction amounts (NGN)
    |--------------------------------------------------------------------------
    */
    'min_buy_ngn' => (float) env('TRADING_MIN_BUY_NGN', 1000),
    'min_sell_ngn' => (float) env('TRADING_MIN_SELL_NGN', 1000),

    /*
    |--------------------------------------------------------------------------
    | CoinGecko API
    |--------------------------------------------------------------------------
    */
    'coingecko' => [
        'base_url' => env('COINGECKO_BASE_URL', 'https://api.coingecko.com/api/v3'),
        'timeout' => (int) env('COINGECKO_TIMEOUT', 10),
        'cache_ttl_seconds' => (int) env('COINGECKO_CACHE_TTL', 60),
    ],
];
