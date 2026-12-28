<?php

namespace App\Payments;

use RuntimeException;

class Gateways
{
    private const CLASSES = [
        'paystack' => PaystackGateway::class,
        'flutterwave' => FlutterwaveGateway::class,
        'bachs' => BachsGateway::class,
        'stripe' => StripeGateway::class,
        'fake' => FakeGateway::class,
    ];

    /** @return array<string, PaymentGateway> Gateways offered to users, keyed by name. */
    public function enabled(): array
    {
        $enabled = [];

        foreach (config('wallet.gateways') as $name) {
            if (isset(self::CLASSES[$name]) && $this->allowed($name)) {
                $enabled[$name] = $this->get($name);
            }
        }

        return $enabled;
    }

    /** Also resolves a gateway that was switched off, so its earlier payments still settle. */
    public function get(string $name): PaymentGateway
    {
        if (! isset(self::CLASSES[$name]) || ! $this->allowed($name)) {
            throw new RuntimeException("Payment gateway \"{$name}\" is not available.");
        }

        return app(self::CLASSES[$name]);
    }

    private function allowed(string $name): bool
    {
        return $name !== 'fake' || (! app()->isProduction() && in_array('fake', config('wallet.gateways'), true));
    }
}
