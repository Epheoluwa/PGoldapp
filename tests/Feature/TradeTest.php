<?php

namespace Tests\Feature;

use App\Models\CryptoHolding;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::clear();
    }

    private function fakeCoinGeckoRates(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::response([
                'bitcoin' => ['ngn' => 100_000_000],
                'ethereum' => ['ngn' => 4_000_000],
                'tether' => ['ngn' => 1500],
            ], 200),
        ]);
    }

    public function test_buy_requires_auth(): void
    {
        $response = $this->postJson('/api/v1/trades/buy', [
            'crypto_symbol' => 'usdt',
            'amount_ngn' => 5000,
        ]);
        $response->assertStatus(401);
    }

    public function test_buy_validates_symbol_and_amount(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/buy', [
                'crypto_symbol' => 'invalid',
                'amount_ngn' => 100,
            ]);
        $response->assertStatus(422);
    }

    public function test_buy_rejects_below_minimum(): void
    {
        $this->fakeCoinGeckoRates();
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 100_000]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/buy', [
                'crypto_symbol' => 'usdt',
                'amount_ngn' => 500,
            ]);
        $response->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_buy_rejects_insufficient_balance(): void
    {
        $this->fakeCoinGeckoRates();
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 100]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/buy', [
                'crypto_symbol' => 'usdt',
                'amount_ngn' => 5000,
            ]);
        $response->assertStatus(422);
    }

    public function test_buy_success_debits_wallet_and_credits_crypto(): void
    {
        $this->fakeCoinGeckoRates();
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 20_000]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/buy', [
                'crypto_symbol' => 'usdt',
                'amount_ngn' => 5000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('trade.type', 'buy')
            ->assertJsonPath('trade.crypto_symbol', 'USDT');
        $this->assertEqualsWithDelta(50, (float) $response->json('trade.fee_ngn'), 0.01); // 1% of 5000

        $user->refresh();
        $wallet = $user->wallet;
        $this->assertEqualsWithDelta(20000 - 5050, (float) $wallet->balance_ngn, 0.01);

        $holding = $user->cryptoHoldings()->where('symbol', 'usdt')->first();
        $this->assertNotNull($holding);
        $this->assertGreaterThan(0, (float) $holding->balance);
    }

    public function test_sell_success_credits_wallet_and_debits_crypto(): void
    {
        $this->fakeCoinGeckoRates();
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 0]);
        CryptoHolding::create(['user_id' => $user->id, 'symbol' => 'usdt', 'balance' => 100]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/sell', [
                'crypto_symbol' => 'usdt',
                'amount_ngn' => 3000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('trade.type', 'sell')
            ->assertJsonPath('trade.crypto_symbol', 'USDT');

        $user->refresh();
        $wallet = $user->wallet;
        $this->assertGreaterThan(0, (float) $wallet->balance_ngn);
        $holding = $user->cryptoHoldings()->where('symbol', 'usdt')->first();
        $this->assertNotNull($holding);
        $this->assertLessThan(100, (float) $holding->balance);
    }

    public function test_sell_rejects_insufficient_crypto(): void
    {
        $this->fakeCoinGeckoRates();
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 0]);
        CryptoHolding::create(['user_id' => $user->id, 'symbol' => 'usdt', 'balance' => 0.5]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trades/sell', [
                'crypto_symbol' => 'usdt',
                'amount_ngn' => 100_000,
            ]);
        $response->assertStatus(422);
    }
}
