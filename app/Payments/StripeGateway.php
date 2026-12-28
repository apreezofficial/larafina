<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

class StripeGateway extends HttpGateway
{
    private const URL = 'https://api.stripe.com/v1';

    public function label(): string
    {
        return 'Stripe';
    }

    public function checkoutUrl(Payment $payment): string
    {
        $response = $this->http(self::URL)
            ->asForm()
            ->withHeader('Idempotency-Key', $payment->reference)
            ->post('/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => $payment->reference,
                'customer_email' => $payment->user->email,
                'success_url' => route('payments.callback', $payment),
                'cancel_url' => route('dashboard'),
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => ['currency' => 'ngn', 'unit_amount' => $payment->amount, 'product_data' => ['name' => 'Wallet funding']],
                ]],
            ]);

        $url = $this->redirectTo($response, 'url');
        $payment->update(['gateway_id' => $response->json('id')]);

        return $url;
    }

    public function isPaid(Payment $payment): bool
    {
        if ($payment->gateway_id === null) {
            return false;
        }

        $response = $this->lookup($this->http(self::URL)->get('/checkout/sessions/'.rawurlencode($payment->gateway_id)));

        return $response !== null
            && $response->json('status') === 'complete'
            && $response->json('payment_status') === 'paid'
            && $response->json('client_reference_id') === $payment->reference
            && $response->json('currency') === 'ngn'
            && $response->json('amount_total') === $payment->amount;
    }

    public function webhookReference(Request $request): ?string
    {
        $this->assertTimestampedSignature((string) $request->header('Stripe-Signature'), $request->getContent(), $this->config('webhook_secret'));

        return in_array($request->json('type'), ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
            ? $request->json('data.object.client_reference_id')
            : null;
    }
}
