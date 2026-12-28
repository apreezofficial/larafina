<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** A 4-digit PIN is only safe with a strict limit on wrong guesses. */
class TransactionPin
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 900;

    public function verify(User $user, string $pin): void
    {
        $key = "pin:{$user->id}";

        // Count the attempt before checking it, so parallel guesses cannot slip past the limit.
        if (RateLimiter::hit($key, self::LOCK_SECONDS) > self::MAX_ATTEMPTS) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages(['pin' => "Too many wrong PINs. Try again in {$minutes} minutes."]);
        }

        if (! Hash::check($pin, $user->pin)) {
            throw ValidationException::withMessages(['pin' => 'Wrong PIN.']);
        }

        RateLimiter::clear($key);
    }
}
