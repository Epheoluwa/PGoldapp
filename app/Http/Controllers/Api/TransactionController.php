<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * List user's trade history with optional filters and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Trade::query()->where('user_id', $request->user()->id);

        if ($request->filled('type')) {
            $type = strtolower($request->type);
            if (in_array($type, [Trade::TYPE_BUY, Trade::TYPE_SELL], true)) {
                $query->where('type', $type);
            }
        }

        if ($request->filled('crypto_symbol')) {
            $symbol = strtolower($request->crypto_symbol);
            if (in_array($symbol, ['btc', 'eth', 'usdt'], true)) {
                $query->where('crypto_symbol', $symbol);
            }
        }

        $query->orderByDesc('created_at');
        $perPage = min((int) $request->get('per_page', 15), 50);
        $trades = $query->paginate($perPage);

        $data = collect($trades->items())->map(fn (Trade $trade) => [
            'id' => $trade->id,
            'type' => $trade->type,
            'crypto_symbol' => strtoupper($trade->crypto_symbol),
            'amount_ngn' => (float) $trade->amount_ngn,
            'amount_crypto' => (float) $trade->amount_crypto,
            'rate_ngn_per_unit' => (float) $trade->rate_ngn_per_unit,
            'fee_ngn' => (float) $trade->fee_ngn,
            'total_ngn' => (float) $trade->total_ngn,
            'created_at' => $trade->created_at->toIso8601String(),
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $trades->currentPage(),
                'last_page' => $trades->lastPage(),
                'per_page' => $trades->perPage(),
                'total' => $trades->total(),
            ],
        ]);
    }
}
