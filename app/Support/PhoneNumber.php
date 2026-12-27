<?php

namespace App\Support;

class PhoneNumber
{
    /** Normalize Malaysian local, country-code, and formatted phone input. */
    public static function normalize(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        if (str_starts_with($digits, '0')) {
            $digits = '60' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '60')) {
            $digits = '60' . $digits;
        }

        return '+' . $digits;
    }
}
