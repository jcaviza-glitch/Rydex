<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ReservationSource: string
{
    use HasOptions;

    /** Made by staff: at the counter or over the phone. */
    case WalkIn = 'walk_in';

    /** Requested through the public booking form. */
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Walk-in',
            self::Online => 'Online',
        };
    }
}
