<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // buy, sell
            $table->string('crypto_symbol', 10); // btc, eth, usdt
            $table->decimal('amount_ngn', 18, 2)->unsigned();
            $table->decimal('amount_crypto', 24, 12)->unsigned();
            $table->decimal('rate_ngn_per_unit', 18, 2)->unsigned();
            $table->decimal('fee_ngn', 18, 2)->default(0)->unsigned();
            $table->decimal('total_ngn', 18, 2)->unsigned(); // amount + fee for buy, amount - fee for sell
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
