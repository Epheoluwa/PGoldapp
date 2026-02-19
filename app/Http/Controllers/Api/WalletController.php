<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $wallet = $user->wallet;

        if (! $wallet) {
            $wallet = $user->wallet()->create(['balance_ngn' => 0]);
        }

        $holdings = $user->cryptoHoldings()
            ->get()
            ->map(fn ($h) => [
                'symbol' => strtoupper($h->symbol),
                'balance' => (float) $h->balance,
            ])
            ->values();

        return response()->json([
            'balance_ngn' => (float) $wallet->balance_ngn,
            'crypto_holdings' => $holdings,
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;
        if (! $wallet) {
            return response()->json(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0]]);
        }

        $perPage = min((int) $request->get('per_page', 15), 50);
        $transactions = $wallet->transactions()->paginate($perPage);

        return response()->json([
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    public function deposit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:10000000'], // Min ₦100, Max ₦10M
        ]);

        $user = $request->user();
        $amount = (float) $validated['amount'];

        $wallet = $user->wallet;
        if (! $wallet) {
            $wallet = Wallet::create(['user_id' => $user->id, 'balance_ngn' => 0]);
        }

        $transaction = DB::transaction(function () use ($wallet, $amount) {
            $wallet->increment('balance_ngn', $amount);
            $wallet->refresh();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_CREDIT,
                'amount' => $amount,
                'balance_after' => $wallet->balance_ngn,
                'reference_type' => 'deposit',
                'description' => 'Wallet top-up - ₦' . number_format($amount, 2),
            ]);
        });

        return response()->json([
            'message' => 'Wallet topped up successfully.',
            'transaction' => [
                'id' => $transaction->id,
                'type' => $transaction->type,
                'amount' => (float) $transaction->amount,
                'balance_after' => (float) $transaction->balance_after,
                'description' => $transaction->description,
                'created_at' => $transaction->created_at->toIso8601String(),
            ],
            'wallet' => [
                'balance_ngn' => (float) $wallet->balance_ngn,
            ],
        ], 201);
    }
}
