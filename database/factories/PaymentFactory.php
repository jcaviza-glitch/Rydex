<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        $method = fake()->randomElement(PaymentMethod::cases());

        return [
            'reservation_id' => Reservation::factory(),
            'amount' => fake()->numberBetween(2, 20) * 50,
            'method' => $method,
            'paid_at' => now(),
            'reference' => $method === PaymentMethod::Cash ? null : fake()->numerify('#### ### ####'),
            'received_by' => null,
            'notes' => null,
        ];
    }
}
