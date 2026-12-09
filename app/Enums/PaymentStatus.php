<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Derived from a reservation's total and the payments against it; never stored.
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Partial => 'Partially paid',
            self::Paid => 'Paid',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unpaid => 'grey',
            self::Partial => 'amber',
            self::Paid => 'green',
        };
    }
}
