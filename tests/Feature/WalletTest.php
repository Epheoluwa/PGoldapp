<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_returns_balance_and_holdings(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 10000]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/wallet');

        $response->assertStatus(200)
            ->assertJsonStructure(['balance_ngn', 'crypto_holdings']);
        $this->assertEqualsWithDelta(10000, (float) $response->json('balance_ngn'), 0.01);
    }

    public function test_wallet_requires_auth(): void
    {
        $response = $this->getJson('/api/v1/wallet');
        $response->assertStatus(401);
    }

    public function test_wallet_transactions_paginated(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance_ngn' => 5000]);
        $wallet->transactions()->create([
            'type' => 'debit',
            'amount' => 100,
            'balance_after' => 4900,
            'description' => 'Test',
        ]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/wallet/transactions');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total']]);
        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
    }
}
