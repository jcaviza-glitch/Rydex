<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum MotorcycleType: string
{
    use HasOptions;

    case Scooter = 'scooter';
    case Underbone = 'underbone';
    case Manual = 'manual';
    case BigBike = 'big_bike';

    public function label(): string
    {
        return match ($this) {
            self::Scooter => 'Scooter',
            self::Underbone => 'Underbone',
            self::Manual => 'Manual',
            self::BigBike => 'Big bike',
        };
    }
}
