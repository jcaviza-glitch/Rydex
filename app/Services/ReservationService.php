<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MotorcycleStatus;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationException;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use App\Support\DateRange;
use App\Support\ReservationCode;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Every reservation rule lives here: booking, confirming, cancelling, check-out, return and no-show.
 * State changes run in transactions that lock the motorcycle row, so two bookings cannot both pass the checks.
 */
class ReservationService
{
    public function __construct(private readonly CustomerService $customers) {}

    /**
     * Book a motorcycle. Staff bookings start confirmed; online requests start pending.
     *
     * @param  Customer|array<string, mixed>  $customer  an existing customer, or validated details for a new one
     */
    public function create(
        Customer|array $customer,
        Motorcycle $motorcycle,
        CarbonInterface $start,
        CarbonInterface $end,
        ReservationSource $source,
        ?User $by = null,
    ): Reservation {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->startOfDay();

        $this->ensureValidDates($start, $end);

        return DB::transaction(function () use ($customer, $motorcycle, $start, $end, $source, $by) {
            $motorcycle = $this->lock($motorcycle);

            $this->ensureBookable($motorcycle, 'booked');
            $this->ensureNoOverlap($motorcycle, $start, $end);

            if (is_array($customer)) {
                $customer = $this->customers->create($customer);
            }

            $days = (int) $start->diffInDays($end) + 1;
            $base = round($days * (float) $motorcycle->daily_rate, 2);

            $reservation = new Reservation([
                'start_date' => $start,
                'end_date' => $end,
                'status' => $source === ReservationSource::Online ? ReservationStatus::Pending : ReservationStatus::Confirmed,
                'source' => $source,
                'daily_rate' => $motorcycle->daily_rate,
                'rental_days' => $days,
                'base_amount' => $base,
                'total_amount' => $base,
                'created_by' => $by?->id,
            ]);
            $reservation->code = ReservationCode::generate();
            $reservation->customer()->associate($customer);
            $reservation->motorcycle()->associate($motorcycle);
            $reservation->save();

            return $reservation;
        });
    }

    /**
     * Booking request from the public site. The customer is found by licence number (their stored details are
     * kept as staff entered them) or created from the form. Same rules as staff bookings; starts pending.
     *
     * @param  array<string, mixed>  $customer  validated, normalised details from the public form
     */
    public function createOnline(array $customer, Motorcycle $motorcycle, CarbonInterface $start, CarbonInterface $end): Reservation
    {
        return DB::transaction(function () use ($customer, $motorcycle, $start, $end) {
            $existing = Customer::where('license_number', $customer['license_number'])->first();

            return $this->create($existing ?? $customer, $motorcycle, $start, $end, ReservationSource::Online);
        });
    }

    /**
     * Customer takes the bike now: book from today and check out in one step.
     *
     * @param  Customer|array<string, mixed>  $customer
     */
    public function walkIn(Customer|array $customer, Motorcycle $motorcycle, CarbonInterface $end, int $odometerOut, User $by): Reservation
    {
        return DB::transaction(function () use ($customer, $motorcycle, $end, $odometerOut, $by) {
            $reservation = $this->create($customer, $motorcycle, today(), $end, ReservationSource::WalkIn, $by);

            return $this->checkOut($reservation, $odometerOut, $by);
        });
    }

    public function confirm(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation) {
            $motorcycle = $this->lock($reservation->motorcycle);
            $reservation = $this->fresh($reservation);

            if ($reservation->status !== ReservationStatus::Pending) {
                throw new ReservationException("Only pending bookings can be confirmed. This one is {$this->statusText($reservation)}.");
            }

            $this->ensureBookable($motorcycle, 'booked');

            $reservation->update(['status' => ReservationStatus::Confirmed]);

            return $reservation;
        });
    }

    public function cancel(Reservation $reservation, string $reason): Reservation
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new ReservationException('Give a reason for cancelling.');
        }

        return DB::transaction(function () use ($reservation, $reason) {
            $reservation = $this->fresh($reservation);

            if (! in_array($reservation->status, [ReservationStatus::Pending, ReservationStatus::Confirmed], true)) {
                throw new ReservationException("Only pending or confirmed bookings can be cancelled. This one is {$this->statusText($reservation)}.");
            }

            $reservation->update(['status' => ReservationStatus::Cancelled, 'cancelled_reason' => $reason]);

            return $reservation;
        });
    }

    public function markNoShow(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation) {
            $reservation = $this->fresh($reservation);

            if ($reservation->status !== ReservationStatus::Confirmed) {
                throw new ReservationException("Only confirmed bookings can be marked as a no-show. This one is {$this->statusText($reservation)}.");
            }

            if (! $reservation->start_date->lt(today())) {
                throw new ReservationException('A booking can be marked as a no-show only after its start date has passed.');
            }

            $reservation->update(['status' => ReservationStatus::NoShow]);

            return $reservation;
        });
    }

    public function checkOut(Reservation $reservation, int $odometerOut, User $by): Reservation
    {
        if ($odometerOut < 0) {
            throw new ReservationException('The odometer reading cannot be negative.');
        }

        return DB::transaction(function () use ($reservation, $odometerOut, $by) {
            $motorcycle = $this->lock($reservation->motorcycle);
            $reservation = $this->fresh($reservation);

            if ($reservation->status !== ReservationStatus::Confirmed) {
                throw new ReservationException("Only confirmed bookings can be checked out. This one is {$this->statusText($reservation)}.");
            }

            if ($reservation->start_date->gt(today())) {
                throw new ReservationException('This booking starts on '.$reservation->start_date->format('j M Y').'. It can be checked out from that day.');
            }

            if ($reservation->end_date->lt(today())) {
                throw new ReservationException('This booking ended on '.$reservation->end_date->format('j M Y').'. Mark it as a no-show instead.');
            }

            $this->ensureBookable($motorcycle, 'checked out');

            $stillOut = Reservation::forMotorcycle($motorcycle)
                ->where('status', ReservationStatus::Ongoing)
                ->whereKeyNot($reservation->id)
                ->first();

            if ($stillOut !== null) {
                throw new ReservationException("{$motorcycle->plate_number} is still out on {$stillOut->code}. Record that return first.");
            }

            $customer = $reservation->customer;
            if ($customer->license_expiry->lt($reservation->end_date)) {
                throw new ReservationException(
                    "{$customer->full_name}'s licence expires on {$customer->license_expiry->format('j M Y')}, "
                    ."before the return date ({$reservation->end_date->format('j M Y')}). Update the licence details or shorten the rental first."
                );
            }

            $reservation->update([
                'status' => ReservationStatus::Ongoing,
                'checked_out_at' => now(),
                'odometer_out' => $odometerOut,
                'checked_out_by' => $by->id,
            ]);

            return $reservation;
        });
    }

    /**
     * Record the motorcycle coming back. Late days are counted from the end date to today.
     */
    public function recordReturn(Reservation $reservation, int $odometerIn, User $by, ?string $condition = null, float|int|string|null $damageFee = 0): Reservation
    {
        $damageFee = round((float) ($damageFee ?? 0), 2);

        if ($damageFee < 0) {
            throw new ReservationException('The damage fee cannot be negative.');
        }

        return DB::transaction(function () use ($reservation, $odometerIn, $by, $condition, $damageFee) {
            $this->lock($reservation->motorcycle);
            $reservation = $this->fresh($reservation);

            if ($reservation->status !== ReservationStatus::Ongoing) {
                throw new ReservationException("Only motorcycles on rent can be returned. This booking is {$this->statusText($reservation)}.");
            }

            if ($reservation->odometer_out !== null && $odometerIn < $reservation->odometer_out) {
                throw new ReservationException(sprintf(
                    'The odometer reading (%s km) cannot be lower than at check-out (%s km).',
                    number_format($odometerIn),
                    number_format($reservation->odometer_out),
                ));
            }

            ['days' => $lateDays, 'fee' => $lateFee] = $reservation->lateChargeOn(today());

            $reservation->update([
                'status' => ReservationStatus::Completed,
                'returned_at' => now(),
                'odometer_in' => $odometerIn,
                'return_condition' => filled($condition) ? trim($condition) : null,
                'late_days' => $lateDays,
                'late_fee' => $lateFee,
                'damage_fee' => $damageFee,
                'total_amount' => round((float) $reservation->base_amount + $lateFee + $damageFee, 2),
                'returned_by' => $by->id,
            ]);

            return $reservation;
        });
    }

    // Rules

    private function ensureValidDates(Carbon $start, Carbon $end): void
    {
        if ($start->lt(today())) {
            throw new ReservationException('The start date cannot be in the past.');
        }

        if ($end->lt($start)) {
            throw new ReservationException('The return date must be on or after the start date.');
        }

        $days = (int) $start->diffInDays($end) + 1;
        $max = (int) config('rental.max_days');

        if ($days > $max) {
            throw new ReservationException("A reservation can be at most {$max} days. This one is {$days}.");
        }
    }

    private function ensureBookable(Motorcycle $motorcycle, string $action): void
    {
        $reason = match ($motorcycle->status) {
            MotorcycleStatus::Maintenance => 'in maintenance',
            MotorcycleStatus::Retired => 'retired',
            MotorcycleStatus::Available => null,
        };

        if ($reason !== null) {
            throw new ReservationException("{$motorcycle->plate_number} is {$reason} and cannot be {$action}.", ReservationException::UNAVAILABLE);
        }
    }

    private function ensureNoOverlap(Motorcycle $motorcycle, Carbon $start, Carbon $end): void
    {
        $clash = Reservation::forMotorcycle($motorcycle)->overlapping($start, $end)->orderBy('start_date')->first();

        if ($clash !== null) {
            throw new ReservationException(
                "{$motorcycle->plate_number} is already booked for ".DateRange::format($clash->start_date, $clash->end_date)
                ." ({$clash->code}). Choose other dates or another motorcycle.",
                ReservationException::OVERLAP,
            );
        }
    }

    // Helpers

    /**
     * Lock the motorcycle row for the rest of the transaction and return a fresh copy.
     */
    private function lock(Motorcycle $motorcycle): Motorcycle
    {
        return Motorcycle::whereKey($motorcycle->id)->lockForUpdate()->firstOrFail();
    }

    private function fresh(Reservation $reservation): Reservation
    {
        return Reservation::with(['customer', 'motorcycle'])->findOrFail($reservation->id);
    }

    private function statusText(Reservation $reservation): string
    {
        return strtolower($reservation->status->label());
    }
}
