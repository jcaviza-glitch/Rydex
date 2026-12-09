<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Reservation;

/**
 * Reservation codes like RX-7K3Q9M. The alphabet leaves out 0/O and 1/I/L so codes can be read over the phone.
 */
final class ReservationCode
{
    private const PREFIX = 'RX-';

    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 6;

    public static function generate(): string
    {
        do {
            $code = self::PREFIX;
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Reservation::where('code', $code)->exists());

        return $code;
    }
}
