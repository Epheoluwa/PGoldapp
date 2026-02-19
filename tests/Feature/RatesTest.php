<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::clear();
    }

    public function test_rates_endpoint_returns_ngn_prices(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::response([
                'bitcoin' => ['ngn' => 100_000_000],
                'ethereum' => ['ngn' => 4_000_000],
                'tether' => ['ngn' => 1500],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/rates');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [['symbol', 'rate_ngn_per_unit']]]);
        $data = $response->json('data');
        $symbols = collect($data)->pluck('symbol')->sort()->values()->all();
        $this->assertEqualsCanonicalizing(['BTC', 'ETH', 'USDT'], $symbols);
    }
}
