<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Flight>
 */
class FlightFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'VY'.fake()->unique()->numberBetween(2000, 8000),
            'date' => now()->toDateString(),
            'departure' => fake()->city(),
            'arrival' => fake()->city(),
            'status' => 'Expected',
            'score' => 0,
            'multiplier' => 0,
            'airport_id' => Airport::factory(),
            'info_checked_at' => now(),
        ];
    }
}
