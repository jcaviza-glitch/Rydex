<?php

namespace Database\Factories;

use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Models\Motorcycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Motorcycle>
 */
class MotorcycleFactory extends Factory
{
    /**
     * Common rental models: [brand, model, type, cc, rate range].
     *
     * @var list<array{0: string, 1: string, 2: MotorcycleType, 3: int, 4: array{0: int, 1: int}}>
     */
    public const MODELS = [
        ['Honda', 'Click 125i', MotorcycleType::Scooter, 125, [500, 650]],
        ['Honda', 'BeAT', MotorcycleType::Scooter, 110, [400, 500]],
        ['Yamaha', 'NMAX 155', MotorcycleType::Scooter, 155, [700, 900]],
        ['Yamaha', 'Aerox 155', MotorcycleType::Scooter, 155, [700, 900]],
        ['Yamaha', 'Mio i 125', MotorcycleType::Scooter, 125, [450, 550]],
        ['Suzuki', 'Raider R150', MotorcycleType::Underbone, 150, [550, 700]],
        ['Honda', 'XRM 125', MotorcycleType::Underbone, 125, [450, 550]],
        ['Yamaha', 'Sniper 155', MotorcycleType::Underbone, 155, [600, 750]],
        ['Honda', 'TMX 125 Alpha', MotorcycleType::Manual, 125, [450, 550]],
        ['Kawasaki', 'Barako II 175', MotorcycleType::Manual, 175, [550, 650]],
        ['Honda', 'XR150L', MotorcycleType::Manual, 150, [800, 1000]],
        ['Kawasaki', 'Ninja 400', MotorcycleType::BigBike, 399, [2500, 3000]],
        ['Honda', 'CB500X', MotorcycleType::BigBike, 471, [3000, 3500]],
        ['Yamaha', 'MT-07', MotorcycleType::BigBike, 689, [3500, 4000]],
    ];

    public function definition(): array
    {
        [$brand, $model, $type, $cc, [$min, $max]] = fake()->randomElement(self::MODELS);

        return [
            'plate_number' => strtoupper(fake()->unique()->bothify('???? ####')),
            'brand' => $brand,
            'model' => $model,
            'year' => fake()->numberBetween(2019, (int) now()->year),
            'type' => $type,
            'color' => fake()->randomElement(['Matte Black', 'Pearl White', 'Candy Red', 'Gunmetal Grey', 'Midnight Blue', 'Silver']),
            'engine_cc' => $cc,
            'daily_rate' => fake()->numberBetween($min / 50, $max / 50) * 50,
            'status' => MotorcycleStatus::Available,
            'photo_path' => null,
            'notes' => null,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => MotorcycleStatus::Maintenance]);
    }

    public function retired(): static
    {
        return $this->state(fn () => ['status' => MotorcycleStatus::Retired]);
    }
}
