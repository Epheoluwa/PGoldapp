<?php

namespace App\Services;

use App\Models\CryptoHolding;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TradeService
{
    public function __construct(
        protected CoinGeckoService $coinGecko
    ) {}

    protected function feePercentage(): float
    {
        return (float) config('trading.fee_percentage', 1.0);
    }

    protected function minBuyNgn(): float
    {
        return (float) config('trading.min_buy_ngn', 1000);
    }

    protected function minSellNgn(): float
    {
        return (float) config('trading.min_sell_ngn', 1000);
    }

    /**
     * Buy crypto with Naira. Deducts (amount_ngn + fee) from wallet and credits crypto.
     *
     * @return Trade
     * @throws InvalidArgumentException|\RuntimeException
     */
    public function buy(User $user, string $cryptoSymbol, float $amountNgn): Trade
    {
        $cryptoSymbol = strtolower($cryptoSymbol);
        $this->validateSymbol($cryptoSymbol);
        if ($amountNgn < $this->minBuyNgn()) {
            throw new InvalidArgumentException("Minimum buy amount is ₦" . number_format($this->minBuyNgn(), 2));
        }

        $rate = $this->coinGecko->getRateInNgn($cryptoSymbol);
        $feeNgn = round($amountNgn * ($this->feePercentage() / 100), 2);
        $totalNgn = $amountNgn + $feeNgn;
        $amountCrypto = $amountNgn / $rate;

        $wallet = $user->wallet;
        if (! $wallet || $wallet->balance_ngn < $totalNgn) {
            throw new InvalidArgumentException('Insufficient Naira balance.');
        }

        return DB::transaction(function () use ($user, $wallet, $cryptoSymbol, $amountNgn, $amountCrypto, $rate, $feeNgn, $totalNgn) {
            $wallet->decrement('balance_ngn', $totalNgn);
            $wallet->refresh();
            $balanceAfter = $wallet->balance_ngn;

            $debit = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_DEBIT,
                'amount' => $totalNgn,
                'balance_after' => $balanceAfter,
                'reference_type' => 'trade',
                'description' => "Buy {$cryptoSymbol} - ₦" . number_format($amountNgn, 2) . " + fee ₦" . number_format($feeNgn, 2),
            ]);

            $trade = Trade::create([
                'user_id' => $user->id,
                'type' => Trade::TYPE_BUY,
                'crypto_symbol' => $cryptoSymbol,
                'amount_ngn' => $amountNgn,
                'amount_crypto' => $amountCrypto,
                'rate_ngn_per_unit' => $rate,
                'fee_ngn' => $feeNgn,
                'total_ngn' => $totalNgn,
            ]);

            $debit->update(['reference_id' => $trade->id]);

            $holding = $user->cryptoHoldings()->firstOrCreate(
                ['symbol' => $cryptoSymbol],
                ['balance' => 0]
            );
            $holding->increment('balance', $amountCrypto);

            return $trade;
        });
    }

    /**
     * Sell crypto for Naira. Deducts crypto and credits (amount_ngn - fee) to wallet.
     *
     * @return Trade
     * @throws InvalidArgumentException|\RuntimeException
     */
    public function sell(User $user, string $cryptoSymbol, float $amountNgn): Trade
    {
        $cryptoSymbol = strtolower($cryptoSymbol);
        $this->validateSymbol($cryptoSymbol);
        if ($amountNgn < $this->minSellNgn()) {
            throw new InvalidArgumentException("Minimum sell amount is ₦" . number_format($this->minSellNgn(), 2));
        }

        $rate = $this->coinGecko->getRateInNgn($cryptoSymbol);
        $amountCrypto = $amountNgn / $rate;
        $feeNgn = round($amountNgn * ($this->feePercentage() / 100), 2);
        $creditNgn = $amountNgn - $feeNgn;

        $holding = $user->cryptoHoldings()->where('symbol', $cryptoSymbol)->first();
        if (! $holding || $holding->balance < $amountCrypto) {
            throw new InvalidArgumentException('Insufficient crypto balance to sell.');
        }

        $wallet = $user->wallet;
        if (! $wallet) {
            $wallet = Wallet::create(['user_id' => $user->id, 'balance_ngn' => 0]);
        }

        return DB::transaction(function () use ($user, $wallet, $holding, $cryptoSymbol, $amountNgn, $amountCrypto, $rate, $feeNgn, $creditNgn) {
            $holding->decrement('balance', $amountCrypto);
            if ($holding->fresh()->balance <= 0) {
                $holding->delete();
            }

            $wallet->increment('balance_ngn', $creditNgn);
            $wallet->refresh();
            $balanceAfter = $wallet->balance_ngn;

            $trade = Trade::create([
                'user_id' => $user->id,
                'type' => Trade::TYPE_SELL,
                'crypto_symbol' => $cryptoSymbol,
                'amount_ngn' => $amountNgn,
                'amount_crypto' => $amountCrypto,
                'rate_ngn_per_unit' => $rate,
                'fee_ngn' => $feeNgn,
                'total_ngn' => $creditNgn,
            ]);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_CREDIT,
                'amount' => $creditNgn,
                'balance_after' => $balanceAfter,
                'reference_type' => 'trade',
                'reference_id' => $trade->id,
                'description' => "Sell {$cryptoSymbol} - ₦" . number_format($amountNgn, 2) . " less fee ₦" . number_format($feeNgn, 2),
            ]);

            return $trade;
        });
    }

    private function validateSymbol(string $symbol): void
    {
        if (! in_array($symbol, CryptoHolding::SUPPORTED_SYMBOLS, true)) {
            throw new InvalidArgumentException("Unsupported crypto symbol. Supported: btc, eth, usdt.");
        }
    }
}
