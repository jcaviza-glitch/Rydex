<?php

namespace Database\Factories;

use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Defaults to open work that started in the last few days.
 *
 * @extends Factory<MaintenanceLog>
 */
class MaintenanceLogFactory extends Factory
{
    public const JOBS = [
        'Change oil and oil filter',
        'Replace front and rear brake pads',
        'Replace rear tyre',
        'Adjust and lubricate chain',
        'Replace drive belt (CVT)',
        'Clean and adjust carburettor',
        'Replace battery',
        'Fix headlight wiring',
        'General tune-up',
    ];

    public function definition(): array
    {
        return [
            'motorcycle_id' => Motorcycle::factory(),
            'started_on' => today()->subDays(fake()->numberBetween(0, 5))->toDateString(),
            'completed_on' => null,
            'description' => fake()->randomElement(self::JOBS),
            'cost' => fake()->numberBetween(4, 60) * 50,
            'created_by' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            $started = Carbon::parse($attributes['started_on'] ?? today()->subDays(30));

            return ['completed_on' => $started->copy()->addDays(fake()->numberBetween(0, 3))->toDateString()];
        });
    }
}
