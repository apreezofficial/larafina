<?php

namespace App\Payments;

use App\Models\Payment;

/** Implement this to plug in Paystack, Flutterwave or another gateway. */
interface PaymentProvider
{
    /** Where to send the user to pay. */
    public function checkoutUrl(Payment $payment): string;

    /**
     * Ask the gateway, server to server, whether exactly $payment->amount was paid
     * for this reference. Never trust what the browser says.
     */
    public function isPaid(Payment $payment): bool;
}
