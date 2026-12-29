<?php

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactor
{
    public function __construct(private Otp $otp) {}

    /** Sends a code if this user gets them by SMS or email. */
    public function sendCode(User $user): void
    {
        if ($user->twoFactorMethod() !== 'app') {
            $this->otp->send($user, 'two-factor', $user->twoFactorMethod());
        }
    }

    /** Accepts a current code or an unused recovery code, each only once. */
    public function verify(User $user, string $code): void
    {
        $key = "two-factor:{$user->id}";

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        RateLimiter::hit($key, 300);
        $code = trim($code);

        if (! (preg_match('/^\d{6}$/', $code) ? $this->useCode($user, $code) : $this->useRecoveryCode($user, $code))) {
            throw ValidationException::withMessages(['code' => 'Wrong code.']);
        }

        RateLimiter::clear($key);
    }

    /** @return list<string> Recovery codes, shown once and stored only as hashes. */
    public function newRecoveryCodes(User $user): array
    {
        $codes = array_map(fn () => Str::lower(Str::random(10)), range(1, 8));
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn (string $code) => hash('sha256', $code), $codes)])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_method' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    private function useCode(User $user, string $code): bool
    {
        return $user->twoFactorMethod() === 'app'
            ? $this->useAppCode($user, $code)
            : $this->otp->check($user, 'two-factor', $code) !== null;
    }

    private function useAppCode(User $user, string $code): bool
    {
        $step = $user->two_factor_secret === null ? null : Totp::match($user->two_factor_secret, $code);

        // Only moves forward, in one statement, so two requests cannot both use a code.
        return $step !== null && User::query()->whereKey($user->id)
            ->where(fn ($query) => $query->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $codes = $locked->two_factor_recovery_codes ?? [];
            $left = array_values(array_diff($codes, [hash('sha256', Str::lower($code))]));

            if (count($left) === count($codes)) {
                return false;
            }

            $locked->forceFill(['two_factor_recovery_codes' => $left])->save();

            return true;
        }, attempts: 3);
    }
}
