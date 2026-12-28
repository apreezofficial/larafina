<?php

namespace App\Rules;

use App\Services\Ledger;
use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class Amount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $kobo = is_string($value) ? Money::toKobo($value) : 0;
        } catch (InvalidArgumentException) {
            $kobo = 0;
        }

        if ($kobo < 1 || $kobo > Ledger::MAX_AMOUNT) {
            $fail('Enter a valid amount, like 1500 or 1500.50.');
        }
    }
}
