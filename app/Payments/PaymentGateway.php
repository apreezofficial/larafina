<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function label(): string;

    /** Start a checkout and return the page to send the user to. */
    public function checkoutUrl(Payment $payment): string;

    /**
     * Ask the gateway, server to server, whether exactly $payment->amount naira
     * was paid for this payment. Never trust what the browser or a webhook says.
     */
    public function isPaid(Payment $payment): bool;

    /**
     * Check the webhook's signature (401 if wrong) and return our payment
     * reference, or null for events that do not concern a payment.
     */
    public function webhookReference(Request $request): ?string;
}
