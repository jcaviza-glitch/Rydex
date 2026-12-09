<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Stored status. "On rent" is not a status: it is derived from an ongoing reservation.
 */
enum MotorcycleStatus: string
{
    use HasOptions;

    case Available = 'available';
    case Maintenance = 'maintenance';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Maintenance => 'In maintenance',
            self::Retired => 'Retired',
        };
    }

    /**
     * Badge colour; the label always goes with it.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Available => 'green',
            self::Maintenance => 'amber',
            self::Retired => 'grey',
        };
    }
}
