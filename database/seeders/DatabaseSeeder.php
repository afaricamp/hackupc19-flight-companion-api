<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates five airports with one flight each, with random scores.
     */
    public function run(): void
    {
        Airport::factory(5)
            ->has(Flight::factory()->state(fn (): array => [
                'score' => fake()->numberBetween(10000, 200000),
                'multiplier' => fake()->randomFloat(1, 0, 30),
            ]))
            ->create();
    }
}
