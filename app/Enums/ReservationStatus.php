<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Lifecycle: pending → confirmed → ongoing → completed, with cancelled and no_show as exits.
 * "Overdue" is not a status: it is ongoing with end_date before today.
 */
enum ReservationStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Ongoing => 'On rent',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-show',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed => 'maroon',
            self::Ongoing => 'green',
            self::Completed => 'neutral',
            self::Cancelled, self::NoShow => 'grey',
        };
    }

    /**
     * Statuses that hold a motorcycle's dates.
     *
     * @return list<self>
     */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed, self::Ongoing];
    }
}
