<?php

namespace Database\Factories;

use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Support\ReservationCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Defaults to a confirmed walk-in booking a few days ahead. Pricing is derived from the dates and rate
 * unless given explicitly, so records stay internally consistent.
 *
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        $start = today()->addDays(fake()->numberBetween(1, 20));

        return [
            'code' => fn () => ReservationCode::generate(),
            'customer_id' => Customer::factory(),
            'motorcycle_id' => Motorcycle::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(fake()->numberBetween(0, 4))->toDateString(),
            'status' => ReservationStatus::Confirmed,
            'source' => ReservationSource::WalkIn,
            'daily_rate' => 550,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Reservation $reservation) {
            $days = (int) Carbon::parse($reservation->start_date)->diffInDays(Carbon::parse($reservation->end_date)) + 1;
            $base = round($days * (float) $reservation->daily_rate, 2);

            $reservation->rental_days ??= $days;
            $reservation->base_amount ??= $base;
            $reservation->total_amount ??= round($base + (float) $reservation->late_fee + (float) $reservation->damage_fee, 2);

            // Handover times follow the final dates, whatever states or overrides were applied.
            $status = $reservation->status;
            if (in_array($status, [ReservationStatus::Ongoing, ReservationStatus::Completed], true)) {
                $reservation->checked_out_at ??= Carbon::parse($reservation->start_date)->setTime(9, 0);
            }
            if ($status === ReservationStatus::Completed) {
                $reservation->returned_at ??= Carbon::parse($reservation->end_date)->addDays((int) $reservation->late_days)->setTime(17, 0);
            }
        });
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ReservationStatus::Pending, 'source' => ReservationSource::Online]);
    }

    public function ongoing(): static
    {
        return $this->state(fn () => [
            'status' => ReservationStatus::Ongoing,
            'odometer_out' => fake()->numberBetween(1000, 30000),
        ]);
    }

    public function completed(): static
    {
        return $this->state(function () {
            $out = fake()->numberBetween(1000, 30000);

            return [
                'status' => ReservationStatus::Completed,
                'odometer_out' => $out,
                'odometer_in' => $out + fake()->numberBetween(40, 400),
            ];
        });
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => ReservationStatus::Cancelled, 'cancelled_reason' => 'Customer changed plans.']);
    }
}
