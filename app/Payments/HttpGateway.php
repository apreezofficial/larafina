<?php

namespace App\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class HttpGateway implements PaymentGateway
{
    protected function config(string $key): string
    {
        $gateway = strtolower($this->label());
        $value = config("services.{$gateway}.{$key}");

        // Failing here matters: an empty signing secret would let anyone forge a signature.
        return is_string($value) && $value !== '' ? $value : throw new RuntimeException("Set services.{$gateway}.{$key} in your .env file.");
    }

    protected function http(string $baseUrl): PendingRequest
    {
        return Http::baseUrl($baseUrl)->withToken($this->config('secret'))->acceptJson()->connectTimeout(5)->timeout(20);
    }

    /** The checkout page from a successful response, or an exception. */
    protected function redirectTo(Response $response, string $field): string
    {
        $url = $response->throw()->json($field);

        return is_string($url) && str_starts_with($url, 'https://') ? $url : throw new RuntimeException($this->label().' did not return a checkout page.');
    }

    /**
     * A lookup of something not yet paid may be a 400 or 404. Anything else that
     * fails is thrown, so a webhook is retried rather than lost.
     */
    protected function lookup(Response $response): ?Response
    {
        return in_array($response->status(), [400, 404], true) ? null : $response->throw();
    }

    /** Verifies a "t=<unix>,v1=<hex hmac of 't.body'>" header, as Stripe and Bachs send. */
    protected function assertTimestampedSignature(string $header, string $body, string $secret): void
    {
        $time = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($name === 't') {
                $time = $value;
            } elseif ($name === 'v1') {
                $signatures[] = $value;
            }
        }

        abort_unless($time !== null && ctype_digit($time) && abs(now()->timestamp - (int) $time) <= 300, 401);

        $expected = hash_hmac('sha256', "{$time}.{$body}", $secret);

        abort_unless(array_any($signatures, fn (string $signature) => hash_equals($expected, $signature)), 401);
    }
}
