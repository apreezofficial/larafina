# Larafina

[![Tests](https://github.com/apreezofficial/larafina/actions/workflows/tests.yml/badge.svg)](https://github.com/apreezofficial/larafina/actions/workflows/tests.yml)

Open source Laravel starter kit for building fintech apps.

## What you get

- Sign up, log in, two-factor login by authenticator app, SMS or email, email verification, password reset and a 4-digit transaction PIN
- A naira wallet per user, stored in whole kobo
- A double-entry ledger with `php artisan ledger:check`
- Transfers that cannot overspend or run twice, with an optional flat fee
- Add money with Paystack, Flutterwave, Bachs or Stripe
- Withdrawals that an admin pays out by bank, with a flat fee (₦50 by default)
- Email alerts for new sign-ins and security changes, an activity page and security headers
- Front page, dashboard, filterable history, receipts, profile and a basic admin page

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

New accounts must verify their email before moving money. Mail is not sent by default: the link is written to `storage/logs/laravel.log`. Set the `MAIL_*` values in `.env` to send real email.

To make one of your own users an admin:

```sh
php artisan user:admin you@example.com
```

## Where things live

| Path | What it does |
| --- | --- |
| `app/Services/Ledger.php` | The only place balances change |
| `app/Services/TransactionPin.php` | PIN check and lockout |
| `app/Payments/` | One file per payment gateway |
| `app/Support/Money.php` | Kobo conversion and formatting |

## Withdrawals

A request takes the money (and `WALLET_WITHDRAWAL_FEE`) out of the wallet and holds it. **Nothing is sent to a bank automatically.** An admin transfers the money, then clicks "Mark paid" on the admin page. "Reject" refunds the user in full.

## Email

Set `MAIL_MAILER` and `MAIL_FROM_ADDRESS` in `.env`. The default, `log`, writes emails to `storage/logs/laravel.log`.

| `MAIL_MAILER` | Also set |
| --- | --- |
| `smtp` | `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` |
| `resend` | `RESEND_API_KEY` |
| `zeptomail` | `ZEPTOMAIL_TOKEN`, and `ZEPTOMAIL_URL` if your account shows a different one |
| `postmark` | `POSTMARK_API_KEY` |
| `mailgun` | `MAILGUN_DOMAIN`, `MAILGUN_SECRET` |

SendGrid, Brevo and others work through `smtp`.

## SMS

Set `SMS_DRIVER` to `termii` (`TERMII_API_KEY`, `TERMII_SENDER_ID`, `TERMII_URL`) or `twilio` (`TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM`). The default, `log`, writes messages to the log and does not work in production.

## Payment gateways

Out of the box only the test payment is on. To use real gateways, list them in `.env` and add their keys:

```sh
PAYMENT_GATEWAYS=paystack,stripe
```

| Gateway | `.env` keys | Webhook URL to set in their dashboard |
| --- | --- | --- |
| Paystack | `PAYSTACK_SECRET_KEY` | `/webhooks/paystack` |
| Flutterwave (v3) | `FLUTTERWAVE_SECRET_KEY`, `FLUTTERWAVE_SECRET_HASH` | `/webhooks/flutterwave` |
| Bachs | `BACHS_SECRET_KEY`, `BACHS_WEBHOOK_SECRET` | `/webhooks/bachs` |
| Stripe | `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET` | `/webhooks/stripe` |

For Stripe, subscribe to `checkout.session.completed` and `checkout.session.async_payment_succeeded`. A wallet is only credited after the gateway's API confirms the status, reference, currency and exact amount.

All payments are in naira. Check that your Stripe account can charge NGN. Bachs needs at least ₦100.

The gateways are tested against faked responses that follow each provider's documentation. Run a payment with your own test keys before going live.

To add another gateway, implement `App\Payments\PaymentGateway` and add it to `App\Payments\Gateways`.

## Before going live

This is a starting point, not a finished banking product.

- Set `APP_ENV=production` and `APP_DEBUG=false`. The test payment lets anyone add money for free in any other environment.
- Use PostgreSQL or MariaDB/MySQL, serve over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Not included: KYC, automatic bank payouts and refunds of deposits.
- Handling other people's money usually needs a licence. Check the rules where you operate.

## Tests

```sh
composer test
```

## License

MIT. See [LICENSE](LICENSE).
