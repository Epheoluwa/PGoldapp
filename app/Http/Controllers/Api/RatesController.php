<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CoinGeckoService;
use Illuminate\Http\JsonResponse;

class RatesController extends Controller
{
    public function index(CoinGeckoService $coinGecko): JsonResponse
    {
        $rates = $coinGecko->getRatesInNgn();
        $data = collect($rates)->map(fn ($rate, $symbol) => [
            'symbol' => strtoupper($symbol),
            'rate_ngn_per_unit' => round($rate, 2),
        ])->values();

        return response()->json(['data' => $data]);
    }
}
