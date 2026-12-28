<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Stands in for a real gateway during development. */
class FakeGateway implements PaymentGateway
{
    public function label(): string
    {
        return 'Test payment';
    }

    public function checkoutUrl(Payment $payment): string
    {
        return route('fake.checkout', $payment);
    }

    public function isPaid(Payment $payment): bool
    {
        return Cache::has("fake-paid:{$payment->reference}");
    }

    public function webhookReference(Request $request): ?string
    {
        abort(404);
    }

    public function pay(Payment $payment): void
    {
        Cache::put("fake-paid:{$payment->reference}", true, now()->addDay());
    }
}
