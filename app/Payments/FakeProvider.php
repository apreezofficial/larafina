<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

/** Stands in for a real gateway during development. */
class FakeProvider implements PaymentProvider
{
    public function checkoutUrl(Payment $payment): string
    {
        return route('fake.checkout', $payment);
    }

    public function isPaid(Payment $payment): bool
    {
        return Cache::has("fake-paid:{$payment->reference}");
    }

    public function pay(Payment $payment): void
    {
        Cache::put("fake-paid:{$payment->reference}", true, now()->addDay());
    }
}
