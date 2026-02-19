<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletDepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_requires_auth(): void
    {
        $response = $this->postJson('/api/v1/wallet/deposit', [
            'amount' => 1000,
        ]);
        $response->assertStatus(401);
    }

    public function test_deposit_validates_amount(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        // Test below minimum
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/wallet/deposit', [
                'amount' => 50,
            ]);
        $response->assertStatus(422);

        // Test above maximum
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/wallet/deposit', [
                'amount' => 20000000,
            ]);
        $response->assertStatus(422);
    }

    public function test_deposit_success_credits_wallet(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id, 'balance_ngn' => 1000]);
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/wallet/deposit', [
                'amount' => 5000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('transaction.type', 'credit');
        $this->assertEqualsWithDelta(6000, (float) $response->json('wallet.balance_ngn'), 0.01);

        $user->refresh();
        $this->assertEqualsWithDelta(6000, (float) $user->wallet->balance_ngn, 0.01);
    }

    public function test_deposit_creates_wallet_if_not_exists(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/wallet/deposit', [
                'amount' => 2000,
            ]);

        $response->assertStatus(201);
        $this->assertEqualsWithDelta(2000, (float) $response->json('wallet.balance_ngn'), 0.01);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance_ngn' => 2000,
        ]);
    }
}
