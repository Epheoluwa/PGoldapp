# PGold – Cryptocurrency Trading API

REST API for a Naira-based crypto trading platform. Users can register, hold a Naira wallet, and buy/sell BTC, ETH, and USDT at rates from CoinGecko, with fees and full transaction history.

## Requirements

- PHP 8.2+
- Composer
- SQLite (default) or MySQL/PostgreSQL

## Setup and run

```bash
# Clone (or use existing repo)
cd PGoldapp

# Install dependencies
composer install

# Environment
cp .env.example .env
php artisan key:generate

# Database (SQLite by default – ensure .env has DB_CONNECTION=sqlite and DB_DATABASE=database/database.sqlite, or set MySQL/Postgres)
touch database/database.sqlite   # if using SQLite
php artisan migrate

# Seed test user (optional): test@example.com / password, wallet ₦50,000
php artisan db:seed

# Run the app
php artisan serve
```

API base: **http://localhost:8000/api/v1**

Use [docs/API.md](docs/API.md) for endpoint details and examples.

## Design decisions and architecture

- **Laravel 11/12** with **Sanctum** for API auth (token-based). No session/cookies for the API.
- **Single “wallet” per user** (Naira). All Naira movements go through `wallet_transactions` so every change is auditable (balance_after, type, reference to trade).
- **Crypto holdings** are stored per user per symbol (`crypto_holdings`). Trades update wallet + holdings in a **DB transaction** to keep balances consistent.
- **Rates**: One external service (`CoinGeckoService`) that calls CoinGecko’s `/simple/price` with `vs_currencies=ngn`. Responses are **cached** (default 60s) to reduce calls and respect free-tier limits.
- **Trade flow**: `TradeService` validates min amounts and balances, gets rate, computes fee, then in one transaction: (1) update wallet, (2) insert wallet_transaction, (3) insert trade, (4) update or create crypto_holding. This avoids partial state on failure.

## Fee structure

- **Percentage of the Naira amount** of the trade (configurable via `TRADING_FEE_PERCENTAGE`, default **1%**).
- **Buy**: user is charged `amount_ngn + fee`; fee = `amount_ngn * (fee_percentage / 100)`.
- **Sell**: user receives `amount_ngn - fee`; same fee formula.
- Rationale: simple, predictable, and easy to explain. Implemented in `TradeService` and config in `config/trading.php` / `.env`.

## CoinGecko integration

- **Endpoint**: `GET https://api.coingecko.com/api/v3/simple/price?ids=bitcoin,ethereum,tether&vs_currencies=ngn`
- **Handling**:  
  - Success: parse NGN rates, cache for `COINGECKO_CACHE_TTL` seconds (default 60).  
  - Non-2xx or invalid/incomplete data: log and throw `ServiceUnavailableHttpException` (503) with a generic message so clients can retry.
- No API key required for the free tier. Rate limits are mitigated by caching; for heavier use, consider a key and/or longer TTL.

## Trade-offs and shortcuts

- **No deposit/withdrawal flows**: Wallet is credited only via sell trades and seeding. Adding deposit/withdrawal would be new endpoints and possibly idempotency keys.
- **Rates in NGN only**: CoinGecko supports NGN; no extra FX layer.
- **No order book or limit orders**: Only immediate buy/sell at current rate.
- **Tests**: Focus on auth, wallet balance, buy/sell rules, and transaction history. No full E2E against live CoinGecko (rate tests can mock the service).
- **Pagination**: Implemented for wallet transactions and trade history; filtering (e.g. by type, symbol) only on trade history as specified.

## How to run tests

```bash
composer test
# or
php artisan test
```

Tests live in `tests/Feature` and cover registration, login, wallet, buy/sell validation and execution, and transaction listing.

## Approximate time spent

Roughly **4–5 hours** (design, migrations, services, controllers, docs, seeders, tests).

## Repository contents

- **README.md** (this file)
- **docs/API.md** – API documentation with request/response examples
- **.env.example** – Required env vars (app, DB, trading, CoinGecko)
- **database/migrations/** – All tables (users, wallets, wallet_transactions, crypto_holdings, trades)
- **database/seeders/** – Test user and wallet balance for evaluation

## License

MIT.
