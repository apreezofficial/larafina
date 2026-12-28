<?php

namespace App\Payments;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\Request;

/** Amounts are decimal strings in naira. Bachs' minimum is ₦100. */
class BachsGateway extends HttpGateway
{
    public function label(): string
    {
        return 'Bachs';
    }

    public function checkoutUrl(Payment $payment): string
    {
        $response = $this->http($this->url())
            ->withHeader('Idempotency-Key', $payment->reference)
            ->post('/v1/checkout-sessions', [
                'pricing' => ['currency' => 'NGN', 'amount' => Money::toDecimal($payment->amount), 'price_type' => 'fixed'],
                'reference' => $payment->reference,
                'customer' => ['email' => $payment->user->email, 'name' => $payment->user->name],
                'success_url' => route('payments.callback', $payment),
                'cancel_url' => route('dashboard'),
            ]);

        $url = $this->redirectTo($response, 'checkout_url');
        $payment->update(['gateway_id' => $response->json('checkout_id')]);

        return $url;
    }

    public function isPaid(Payment $payment): bool
    {
        if ($payment->gateway_id === null) {
            return false;
        }

        $response = $this->lookup($this->http($this->url())->get('/v1/checkout-sessions/'.rawurlencode($payment->gateway_id)));
        $amount = $response?->json('amount');

        return $response !== null
            && $response->json('status') === 'completed'
            // Their docs use "succeeded" on this endpoint and "paid" on the webhook.
            && in_array($response->json('payment_status'), ['succeeded', 'paid'], true)
            && $response->json('reference') === $payment->reference
            && $response->json('currency') === 'NGN'
            && is_numeric($amount)
            && (int) round($amount * 100) === $payment->amount;
    }

    public function webhookReference(Request $request): ?string
    {
        $this->assertTimestampedSignature((string) $request->header('X-Bachs-Signature-V2'), $request->getContent(), $this->config('webhook_secret'));

        return in_array($request->json('type'), ['collection.succeeded', 'checkout.completed'], true) ? $request->json('data.reference') : null;
    }

    private function url(): string
    {
        return str_starts_with($this->config('secret'), 'sk_live_') ? 'https://api.bachs.io' : 'https://sandbox-api.bachs.io';
    }
}
