<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
            ]
        );

        $wallet = $user->wallet ?? Wallet::create(['user_id' => $user->id, 'balance_ngn' => 0]);
        if ((float) $wallet->balance_ngn === 0.0) {
            $wallet->update(['balance_ngn' => 50000.00]);
        }

        $this->command->info('Test user: test@example.com / password');
        $this->command->info('Wallet seeded with ₦50,000 for testing.');
    }
}
