<?php

namespace App\Services;

use App\Models\CryptoHolding;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class CoinGeckoService
{
    protected function baseUrl(): string
    {
        return config('trading.coingecko.base_url', 'https://api.coingecko.com/api/v3');
    }

    protected function timeout(): int
    {
        return config('trading.coingecko.timeout', 10);
    }

    protected function cacheTtl(): int
    {
        return config('trading.coingecko.cache_ttl_seconds', 60);
    }

    /**
     * Get current prices in NGN for BTC, ETH, USDT.
     *
     * @return array<string, float> symbol => rate in NGN per unit
     * @throws \RuntimeException
     */
    public function getRatesInNgn(): array
    {
        $cacheKey = 'coingecko_rates_ngn';

        return Cache::remember($cacheKey, $this->cacheTtl(), function () {
            $ids = implode(',', array_values(config('trading.crypto')));
            $url = $this->baseUrl() . "/simple/price?ids={$ids}&vs_currencies=ngn";

            $response = Http::timeout($this->timeout())->get($url);

            if (! $response->successful()) {
                Log::warning('CoinGecko API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new ServiceUnavailableHttpException(null, 'Unable to fetch crypto rates. Please try again later.');
            }

            $data = $response->json();
            if (! is_array($data)) {
                throw new ServiceUnavailableHttpException(null, 'Invalid response from rate provider.');
            }

            $symbolToId = array_flip(config('trading.crypto'));
            $rates = [];
            foreach ($data as $id => $currencies) {
                $symbol = $symbolToId[$id] ?? null;
                if ($symbol && isset($currencies['ngn'])) {
                    $rates[$symbol] = (float) $currencies['ngn'];
                }
            }

            if (count($rates) !== count(CryptoHolding::SUPPORTED_SYMBOLS)) {
                throw new ServiceUnavailableHttpException(null, 'Incomplete rate data received.');
            }

            return $rates;
        });
    }

    /**
     * Get rate for a single symbol (NGN per unit).
     */
    public function getRateInNgn(string $symbol): float
    {
        $rates = $this->getRatesInNgn();
        $symbol = strtolower($symbol);
        if (! isset($rates[$symbol])) {
            throw new \InvalidArgumentException("Unsupported crypto symbol: {$symbol}");
        }
        return $rates[$symbol];
    }
}
