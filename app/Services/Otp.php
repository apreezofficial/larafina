<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\OneTimeCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Six-digit codes sent by SMS or email. Each lasts ten minutes and works once. */
class Otp
{
    private const MINUTES = 10;

    public function __construct(private Sms $sms) {}

    /**
     * @param  string  $purpose  keeps a code for one action from working for another
     * @param  string  $to  a phone number for "sms", otherwise the user's email is used
     */
    public function send(User $user, string $purpose, string $channel, ?string $to = null): void
    {
        $to = $channel === 'sms' ? ($to ?? $user->phone) : $user->email;

        // Limited per user and per destination, so this cannot be used to spam a number or run up a bill.
        $limits = ["otp-wait:{$user->id}:{$purpose}" => [1, 60], "otp-user:{$user->id}" => [6, 3600], "otp-to:{$to}" => [6, 3600]];

        foreach ($limits as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['code' => 'Please wait '.RateLimiter::availableIn($key).' seconds before asking for another code.']);
            }
        }

        foreach ($limits as $key => [, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($user, $purpose), ['hash' => hash('sha256', $code), 'to' => $to], now()->addMinutes(self::MINUTES));
        $message = 'Your '.config('app.name')." code is {$code}. It expires in ".self::MINUTES.' minutes. Do not share it.';

        try {
            $channel === 'sms' ? $this->sms->send($to, $message) : $user->notify(new OneTimeCode($message));
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['code' => 'Could not send the code. Try again shortly.']);
        }
    }

    /** Returns where the code was sent if it is right, using it up; otherwise null. */
    public function check(User $user, string $purpose, string $code): ?string
    {
        $key = $this->key($user, $purpose);

        return Cache::lock("{$key}:lock", 5)->block(3, function () use ($key, $code) {
            $sent = Cache::get($key);

            if ($sent === null) {
                return null;
            }

            // Five wrong guesses and the code is gone.
            if (RateLimiter::hit("{$key}:tries:{$sent['hash']}", self::MINUTES * 60) > 5 || ! hash_equals($sent['hash'], hash('sha256', $code))) {
                return null;
            }

            Cache::forget($key);

            return $sent['to'];
        });
    }

    private function key(User $user, string $purpose): string
    {
        return "otp:{$user->id}:{$purpose}";
    }
}
