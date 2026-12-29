<?php

namespace App\Support;

class Phone
{
    /** International format, treating a local 0XXXXXXXXXX number as Nigerian. Null if it is not a number. */
    public static function normalize(string $input): ?string
    {
        $phone = preg_replace('/[\s\-()]/', '', $input);

        if (preg_match('/^0\d{10}$/', $phone)) {
            return '+234'.substr($phone, 1);
        }

        return preg_match('/^\+?[1-9]\d{9,14}$/', $phone) ? '+'.ltrim($phone, '+') : null;
    }
}
