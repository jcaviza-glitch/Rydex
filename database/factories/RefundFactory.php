<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Refund;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory()->cancelled(),
            'amount' => fake()->numberBetween(2, 10) * 50,
            'method' => PaymentMethod::Cash,
            'refunded_at' => now(),
            'reference' => null,
            'reason' => 'Booking cancelled ahead of time.',
            'refunded_by' => null,
        ];
    }
}
