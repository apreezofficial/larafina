<?php

namespace App\Support;

use InvalidArgumentException;

/** All money is stored as whole kobo. Floats are never used. */
final class Money
{
    public static function toKobo(string $amount): int
    {
        if (! preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/D', $amount, $m)) {
            throw new InvalidArgumentException('Invalid amount.');
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    /** Kobo as a plain naira string, e.g. "1500.50", for APIs that want that. */
    public static function toDecimal(int $kobo): string
    {
        return intdiv($kobo, 100).'.'.str_pad((string) ($kobo % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format(int $kobo): string
    {
        $abs = abs($kobo);

        return ($kobo < 0 ? '-' : '').'₦'.number_format(intdiv($abs, 100)).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
