<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Take a payment against a reservation. The reservation row is locked so two payments
     * recorded at the same moment cannot together go over the balance.
     */
    public function record(
        Reservation $reservation,
        float|int|string $amount,
        PaymentMethod $method,
        User $by,
        ?string $reference = null,
        ?string $notes = null,
        ?CarbonInterface $paidAt = null,
    ): Payment {
        $cents = (int) round((float) $amount * 100);

        if ($cents <= 0) {
            throw new PaymentException('Enter an amount greater than ₱0.00.');
        }

        return DB::transaction(function () use ($reservation, $cents, $method, $by, $reference, $notes, $paidAt) {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($reservation->status === ReservationStatus::Cancelled) {
                throw new PaymentException('Payments cannot be taken on a cancelled booking.');
            }

            $balanceCents = (int) round($reservation->balance() * 100);

            if ($balanceCents <= 0) {
                throw new PaymentException('This booking is fully paid.');
            }

            if ($cents > $balanceCents) {
                throw new PaymentException(Money::format($cents / 100).' is more than the balance of '.Money::format($balanceCents / 100).'.');
            }

            return $reservation->payments()->create([
                'amount' => $cents / 100,
                'method' => $method,
                'paid_at' => $paidAt ?? now(),
                'reference' => filled($reference) ? trim($reference) : null,
                'received_by' => $by->id,
                'notes' => filled($notes) ? trim($notes) : null,
            ]);
        });
    }

    /**
     * Return money for a booking that did not go ahead (cancelled or no-show), up to what was paid and not
     * yet refunded. Whatever is not refunded stays with the shop, e.g. as a cancellation fee.
     */
    public function refund(
        Reservation $reservation,
        float|int|string $amount,
        PaymentMethod $method,
        User $by,
        string $reason,
        ?string $reference = null,
        ?CarbonInterface $refundedAt = null,
    ): Refund {
        $cents = (int) round((float) $amount * 100);
        $reason = trim($reason);

        if ($cents <= 0) {
            throw new PaymentException('Enter an amount greater than ₱0.00.');
        }

        if ($reason === '') {
            throw new PaymentException('Give a reason for the refund.');
        }

        return DB::transaction(function () use ($reservation, $cents, $method, $by, $reason, $reference, $refundedAt) {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($reservation->status, [ReservationStatus::Cancelled, ReservationStatus::NoShow], true)) {
                throw new PaymentException('Refunds are only given on cancelled bookings and no-shows. This booking is '.strtolower($reservation->status->label()).'.');
            }

            $refundableCents = (int) round($reservation->paidAmount() * 100);

            if ($refundableCents <= 0) {
                throw new PaymentException('Nothing is left to refund on this booking.');
            }

            if ($cents > $refundableCents) {
                throw new PaymentException(Money::format($cents / 100).' is more than the '.Money::format($refundableCents / 100).' paid and not yet refunded.');
            }

            return $reservation->refunds()->create([
                'amount' => $cents / 100,
                'method' => $method,
                'refunded_at' => $refundedAt ?? now(),
                'reference' => filled($reference) ? trim($reference) : null,
                'reason' => $reason,
                'refunded_by' => $by->id,
            ]);
        });
    }
}
