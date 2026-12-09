<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Philippine mobile numbers, stored as 11 digits: 09171234567.
 */
final class PhoneNumber
{
    public const PATTERN = '/^09\d{9}$/';

    /**
     * "+63 917-123-4567", "63 917 123 4567" and "0917 123 4567" all become "09171234567".
     * Anything that does not look like a PH mobile is returned with separators removed, for validation to reject.
     */
    public static function normalize(string $input): string
    {
        $digits = preg_replace('/[\s\-().]/', '', trim($input));

        if (preg_match('/^\+?63(9\d{9})$/', $digits, $m) === 1) {
            return '0'.$m[1];
        }

        return $digits;
    }

    /**
     * "0917 123 4567"
     */
    public static function format(string $phone): string
    {
        return preg_match('/^(\d{4})(\d{3})(\d{4})$/', $phone, $m) === 1
            ? "{$m[1]} {$m[2]} {$m[3]}"
            : $phone;
    }
}
