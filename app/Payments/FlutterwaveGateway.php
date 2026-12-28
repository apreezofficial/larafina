<?php

namespace App\Payments;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\Request;

/** Flutterwave v3. Its amounts are in naira, not kobo. */
class FlutterwaveGateway extends HttpGateway
{
    private const URL = 'https://api.flutterwave.com/v3';

    public function label(): string
    {
        return 'Flutterwave';
    }

    public function checkoutUrl(Payment $payment): string
    {
        return $this->redirectTo($this->http(self::URL)->post('/payments', [
            'tx_ref' => $payment->reference,
            'amount' => Money::toDecimal($payment->amount),
            'currency' => 'NGN',
            'redirect_url' => route('payments.callback', $payment),
            'customer' => ['email' => $payment->user->email, 'name' => $payment->user->name],
        ]), 'data.link');
    }

    public function isPaid(Payment $payment): bool
    {
        $response = $this->lookup($this->http(self::URL)->get('/transactions/verify_by_reference', ['tx_ref' => $payment->reference]));
        $amount = $response?->json('data.amount');

        return $response !== null
            && $response->json('data.status') === 'successful'
            && $response->json('data.tx_ref') === $payment->reference
            && $response->json('data.currency') === 'NGN'
            && is_numeric($amount)
            && (int) round($amount * 100) === $payment->amount;
    }

    public function webhookReference(Request $request): ?string
    {
        // v3 sends the secret hash itself rather than signing the body.
        abort_unless(hash_equals($this->config('webhook_secret'), (string) $request->header('verif-hash')), 401);

        return $request->json('event') === 'charge.completed' ? $request->json('data.tx_ref') : null;
    }
}
