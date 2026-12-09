<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * A reservation rule refused the action (double-booking, wrong status, expired licence, ...).
 * The code tells the public booking form which refusals need a customer-facing message.
 */
class ReservationException extends BusinessRuleException
{
    /** The dates clash with another booking. The message names that booking, so it is for staff only. */
    public const OVERLAP = 1;

    /** The motorcycle is in maintenance or retired. */
    public const UNAVAILABLE = 2;

    public function isOverlap(): bool
    {
        return $this->getCode() === self::OVERLAP;
    }

    public function isUnavailable(): bool
    {
        return $this->getCode() === self::UNAVAILABLE;
    }
}
