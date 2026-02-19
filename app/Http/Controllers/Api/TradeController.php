<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TradeController extends Controller
{
    public function buy(Request $request, TradeService $tradeService): JsonResponse
    {
        $validated = $request->validate([
            'crypto_symbol' => ['required', 'string', 'in:btc,eth,usdt'],
            'amount_ngn' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $trade = $tradeService->buy(
                $request->user(),
                $validated['crypto_symbol'],
                (float) $validated['amount_ngn']
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Buy order executed successfully.',
            'trade' => [
                'id' => $trade->id,
                'type' => $trade->type,
                'crypto_symbol' => strtoupper($trade->crypto_symbol),
                'amount_ngn' => (float) $trade->amount_ngn,
                'amount_crypto' => (float) $trade->amount_crypto,
                'rate_ngn_per_unit' => (float) $trade->rate_ngn_per_unit,
                'fee_ngn' => (float) $trade->fee_ngn,
                'total_ngn' => (float) $trade->total_ngn,
                'created_at' => $trade->created_at->toIso8601String(),
            ],
        ], 201);
    }

    public function sell(Request $request, TradeService $tradeService): JsonResponse
    {
        $validated = $request->validate([
            'crypto_symbol' => ['required', 'string', 'in:btc,eth,usdt'],
            'amount_ngn' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $trade = $tradeService->sell(
                $request->user(),
                $validated['crypto_symbol'],
                (float) $validated['amount_ngn']
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Sell order executed successfully.',
            'trade' => [
                'id' => $trade->id,
                'type' => $trade->type,
                'crypto_symbol' => strtoupper($trade->crypto_symbol),
                'amount_ngn' => (float) $trade->amount_ngn,
                'amount_crypto' => (float) $trade->amount_crypto,
                'rate_ngn_per_unit' => (float) $trade->rate_ngn_per_unit,
                'fee_ngn' => (float) $trade->fee_ngn,
                'total_ngn' => (float) $trade->total_ngn,
                'created_at' => $trade->created_at->toIso8601String(),
            ],
        ], 201);
    }
}
