<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Flight;
use App\Models\User;
use App\Models\UserGame;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserGame>
 */
class UserGameFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'flight_id' => Flight::factory(),
            'score' => fake()->numberBetween(100, 20000),
            'multiplier' => fake()->randomFloat(1, 0, 3),
        ];
    }
}
