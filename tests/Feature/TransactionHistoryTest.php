<?php

namespace Tests\Feature;

use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_transactions_require_auth(): void
    {
        $response = $this->getJson('/api/v1/transactions');
        $response->assertStatus(401);
    }

    public function test_transactions_list_with_pagination(): void
    {
        $user = User::factory()->create();
        Trade::create([
            'user_id' => $user->id,
            'type' => 'buy',
            'crypto_symbol' => 'usdt',
            'amount_ngn' => 1000,
            'amount_crypto' => 1,
            'rate_ngn_per_unit' => 1000,
            'fee_ngn' => 10,
            'total_ngn' => 1010,
        ]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/transactions');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total']]);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_transactions_filter_by_type(): void
    {
        $user = User::factory()->create();
        Trade::create([
            'user_id' => $user->id,
            'type' => 'buy',
            'crypto_symbol' => 'usdt',
            'amount_ngn' => 1000,
            'amount_crypto' => 1,
            'rate_ngn_per_unit' => 1000,
            'fee_ngn' => 10,
            'total_ngn' => 1010,
        ]);
        Trade::create([
            'user_id' => $user->id,
            'type' => 'sell',
            'crypto_symbol' => 'usdt',
            'amount_ngn' => 500,
            'amount_crypto' => 0.5,
            'rate_ngn_per_unit' => 1000,
            'fee_ngn' => 5,
            'total_ngn' => 495,
        ]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/transactions?type=buy');

        $response->assertStatus(200);
        foreach ($response->json('data') as $t) {
            $this->assertEquals('buy', $t['type']);
        }
    }

    public function test_transactions_filter_by_crypto_symbol(): void
    {
        $user = User::factory()->create();
        Trade::create([
            'user_id' => $user->id,
            'type' => 'buy',
            'crypto_symbol' => 'btc',
            'amount_ngn' => 10000,
            'amount_crypto' => 0.0001,
            'rate_ngn_per_unit' => 100_000_000,
            'fee_ngn' => 100,
            'total_ngn' => 10100,
        ]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/transactions?crypto_symbol=btc');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('BTC', $response->json('data.0.crypto_symbol'));
    }
}
