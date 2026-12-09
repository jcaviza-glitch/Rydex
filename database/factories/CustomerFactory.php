<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->firstName().' '.fake()->lastName();

        return [
            'full_name' => $name,
            'phone' => '09'.fake()->numerify('#########'),
            'email' => fake()->boolean(70) ? fake()->unique()->safeEmail() : null,
            'address' => fake()->streetAddress().', '.fake()->city(),
            // LTO format, e.g. N01-23-456789
            'license_number' => strtoupper(fake()->unique()->bothify('?##-##-######')),
            'license_expiry' => fake()->dateTimeBetween('+3 months', '+5 years')->format('Y-m-d'),
            'notes' => null,
        ];
    }

    public function expiredLicence(): static
    {
        return $this->state(fn () => ['license_expiry' => today()->subDays(fake()->numberBetween(1, 200))->toDateString()]);
    }

    public function expiringLicence(): static
    {
        return $this->state(fn () => ['license_expiry' => today()->addDays(fake()->numberBetween(1, 30))->toDateString()]);
    }
}
