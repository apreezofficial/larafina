<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

class PaystackGateway extends HttpGateway
{
    private const URL = 'https://api.paystack.co';

    public function label(): string
    {
        return 'Paystack';
    }

    public function checkoutUrl(Payment $payment): string
    {
        return $this->redirectTo($this->http(self::URL)->post('/transaction/initialize', [
            'email' => $payment->user->email,
            'amount' => $payment->amount, // kobo
            'currency' => 'NGN',
            'reference' => $payment->reference,
            'callback_url' => route('payments.callback', $payment),
        ]), 'data.authorization_url');
    }

    public function isPaid(Payment $payment): bool
    {
        $response = $this->lookup($this->http(self::URL)->get('/transaction/verify/'.$payment->reference));

        // "amount" includes the fee when the customer pays it; "requested_amount" is what we asked for.
        $amount = $response?->json('data.amount');
        $requested = $response?->json('data.requested_amount') ?? $amount;

        return $response !== null
            && $response->json('data.status') === 'success'
            && $response->json('data.reference') === $payment->reference
            && $response->json('data.currency') === 'NGN'
            && $requested === $payment->amount
            && $amount >= $payment->amount;
    }

    public function webhookReference(Request $request): ?string
    {
        $expected = hash_hmac('sha512', $request->getContent(), $this->config('secret'));
        abort_unless(hash_equals($expected, (string) $request->header('x-paystack-signature')), 401);

        return $request->json('event') === 'charge.success' ? $request->json('data.reference') : null;
    }
}
