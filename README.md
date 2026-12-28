# Larafina

[![Tests](https://github.com/apreezofficial/larafina/actions/workflows/tests.yml/badge.svg)](https://github.com/apreezofficial/larafina/actions/workflows/tests.yml)

Open source Laravel starter kit for building fintech apps.

## What you get

- Sign up, log in and a 4-digit transaction PIN
- A naira wallet per user, stored in whole kobo
- A double-entry ledger with `php artisan ledger:check`
- Transfers that cannot overspend or run twice
- Add money through a swappable payment provider
- Transaction history and a basic admin page

## Requirements

PHP 8.3+, Composer and Node 22+. Uses SQLite by default; also tested on PostgreSQL and MariaDB.

## Getting started

```sh
git clone https://github.com/apreezofficial/larafina.git
cd larafina
composer setup
php artisan db:seed
php artisan serve
```

Open http://localhost:8000 and log in with `ada@example.com`, `bola@example.com` or `admin@example.com`. The demo password is `password` and the PIN is `1234`.

To make one of your own users an admin:

```sh
php artisan user:admin you@example.com
```

## Where things live

| Path | What it does |
| --- | --- |
| `app/Services/Ledger.php` | The only place balances change |
| `app/Services/TransactionPin.php` | PIN check and lockout |
| `app/Payments/` | Payment provider interface and the test provider |
| `app/Support/Money.php` | Kobo conversion and formatting |

## Adding a real payment provider

1. Implement `App\Payments\PaymentProvider`. `isPaid()` must ask the gateway from your server and confirm the reference **and** the amount.
2. Bind it in `App\Providers\AppServiceProvider` and set `PAYMENT_PROVIDER` in `.env`.
3. Add a webhook route that verifies the gateway's signature and calls `FundWallet::credit()`. It is safe to call more than once.

## Before going live

This is a starting point, not a finished banking product.

- Set `APP_ENV=production` and `APP_DEBUG=false`. The test provider lets anyone add money for free in any other environment.
- Use PostgreSQL or MariaDB/MySQL, serve over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Not included: email verification, password reset, two-factor login, KYC, withdrawals, refunds and fees.
- Handling other people's money usually needs a licence. Check the rules where you operate.

## Tests

```sh
composer test
```

## License

MIT. See [LICENSE](LICENSE).
