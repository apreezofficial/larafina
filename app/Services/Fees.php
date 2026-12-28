<?php

namespace App\Services;

use App\Support\Money;

/** Flat fees, set in naira in config/wallet.php and returned in kobo. */
class Fees
{
    public static function transfer(): int
    {
        return Money::toKobo((string) config('wallet.fees.transfer'));
    }

    public static function withdrawal(): int
    {
        return Money::toKobo((string) config('wallet.fees.withdrawal'));
    }
}
