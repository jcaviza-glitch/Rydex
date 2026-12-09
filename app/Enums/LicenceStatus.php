<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Derived from a customer's licence expiry date; never stored.
 */
enum LicenceStatus: string
{
    use HasOptions;

    case Valid = 'valid';
    case Expiring = 'expiring';
    case Expired = 'expired';

    /** A licence expiring within this many days counts as "expiring soon". */
    public const WARNING_DAYS = 30;

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::Expiring => 'Expiring soon',
            self::Expired => 'Expired',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Valid => 'green',
            self::Expiring => 'amber',
            self::Expired => 'red',
        };
    }
}
