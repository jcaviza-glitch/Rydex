<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The single place money is formatted for display: ₱1,250.00.
 */
final class Money
{
    public const SYMBOL = '₱';

    public static function format(int|float|string|null $amount): string
    {
        $value = round((float) ($amount ?? 0), 2);
        $formatted = self::SYMBOL.number_format(abs($value), 2);

        return $value < 0 ? '-'.$formatted : $formatted;
    }
}
