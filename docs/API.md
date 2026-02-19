# PGold Trading API Documentation

Base URL: `http://localhost:8000/api/v1` (or your `APP_URL` + `/api/v1`)

All authenticated endpoints require the header: `Authorization: Bearer <token>`

---

## Authentication

### Register

`POST /api/v1/register`

**Request body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

**Response (201):**
```json
{
  "message": "Registration successful.",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  },
  "token": "1|...",
  "token_type": "Bearer"
}
```

**Validation errors (422):** `name`, `email`, `password` validation messages.

---

### Login

`POST /api/v1/login`

**Request body:**
```json
{
  "email": "john@example.com",
  "password": "secret123"
}
```

**Response (200):**
```json
{
  "message": "Login successful.",
  "user": { "id": 1, "name": "John Doe", "email": "john@example.com" },
  "token": "2|...",
  "token_type": "Bearer"
}
```

**Invalid credentials (422):** `{ "message": "The provided credentials are incorrect." }` (via validation message on `email`).

---

### Logout

`POST /api/v1/logout` — requires auth.

**Response (200):** `{ "message": "Logged out successfully." }`

---

### Current user

`GET /api/v1/user` — requires auth.

**Response (200):**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com"
}
```

---

## Rates (public)

### Get crypto rates in NGN

`GET /api/v1/rates`

**Response (200):**
```json
{
  "data": [
    { "symbol": "BTC", "rate_ngn_per_unit": 125000000 },
    { "symbol": "ETH", "rate_ngn_per_unit": 4500000 },
    { "symbol": "USDT", "rate_ngn_per_unit": 1650 }
  ]
}
```

Rates are cached for 60 seconds (configurable via `COINGECKO_CACHE_TTL`). On upstream failure, returns **503** with `{ "message": "..." }`.

---

## Wallet (authenticated)

### Get wallet and holdings

`GET /api/v1/wallet`

**Response (200):**
```json
{
  "balance_ngn": 45000.50,
  "crypto_holdings": [
    { "symbol": "USDT", "balance": 100.5 },
    { "symbol": "BTC", "balance": 0.001 }
  ]
}
```

---

### Top up wallet (Deposit)

`POST /api/v1/wallet/deposit` — requires auth.

**Request body:**
```json
{
  "amount": 5000
}
```

- `amount`: Naira amount to deposit (minimum ₦100, maximum ₦10,000,000)

**Response (201):**
```json
{
  "message": "Wallet topped up successfully.",
  "transaction": {
    "id": 1,
    "type": "credit",
    "amount": 5000,
    "balance_after": 5000,
    "description": "Wallet top-up - ₦5,000.00",
    "created_at": "2025-02-18T12:00:00.000000Z"
  },
  "wallet": {
    "balance_ngn": 5000
  }
}
```

**Validation errors (422):** `amount` validation messages (e.g., below minimum, above maximum, invalid format).

---

### Wallet transaction history

`GET /api/v1/wallet/transactions?per_page=15`

Query: `per_page` (optional, max 50, default 15).

**Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "wallet_id": 1,
      "type": "debit",
      "amount": "5000.00",
      "balance_after": "45000.00",
      "reference_type": "trade",
      "reference_id": 1,
      "description": "Buy usdt - ₦5,000.00 + fee ₦50.00",
      "created_at": "2025-02-18T12:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1
  }
}
```

---

## Trades (authenticated)

### Buy crypto

`POST /api/v1/trades/buy`

**Request body:**
```json
{
  "crypto_symbol": "usdt",
  "amount_ngn": 5000
}
```

- `crypto_symbol`: `btc` | `eth` | `usdt`
- `amount_ngn`: Naira amount to spend on crypto (before fee). Fee is added on top; total debit = amount_ngn + fee.

**Response (201):**
```json
{
  "message": "Buy order executed successfully.",
  "trade": {
    "id": 1,
    "type": "buy",
    "crypto_symbol": "USDT",
    "amount_ngn": 5000,
    "amount_crypto": 3.030303030303,
    "rate_ngn_per_unit": 1650,
    "fee_ngn": 50,
    "total_ngn": 5050,
    "created_at": "2025-02-18T12:00:00.000000Z"
  }
}
```

**Errors (422):** Insufficient balance, amount below minimum, or invalid symbol — `{ "message": "..." }`.

---

### Sell crypto

`POST /api/v1/trades/sell`

**Request body:**
```json
{
  "crypto_symbol": "usdt",
  "amount_ngn": 3000
}
```

- `amount_ngn`: Naira value of crypto to sell (at current rate). Fee is deducted; user receives amount_ngn - fee.

**Response (201):** Same shape as buy; `type` is `"sell"`, `total_ngn` is the Naira credited (after fee).

**Errors (422):** Insufficient crypto balance, amount below minimum, or invalid symbol.

---

## Transaction history (authenticated)

`GET /api/v1/transactions?type=buy&crypto_symbol=usdt&per_page=15`

Query parameters:

- `type`: `buy` | `sell` (optional)
- `crypto_symbol`: `btc` | `eth` | `usdt` (optional)
- `per_page`: 1–50 (optional, default 15)

**Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "type": "buy",
      "crypto_symbol": "USDT",
      "amount_ngn": 5000,
      "amount_crypto": 3.03,
      "rate_ngn_per_unit": 1650,
      "fee_ngn": 50,
      "total_ngn": 5050,
      "created_at": "2025-02-18T12:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1
  }
}
```

---

## HTTP status codes

- **200** — Success (GET, login, logout)
- **201** — Created (register, buy, sell)
- **422** — Validation or business rule error (message in body)
- **503** — Rate provider unavailable (e.g. CoinGecko down or rate-limited)
