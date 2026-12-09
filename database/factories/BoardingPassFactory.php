<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardingPass>
 */
class BoardingPassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'flight_id' => Flight::factory(),
            'token_hash' => BoardingPass::hashToken(bin2hex(random_bytes(32))),
            'expires_at' => now()->addDay(),
        ];
    }

    /**
     * A boarding pass whose token is the given plain token.
     */
    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => BoardingPass::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
