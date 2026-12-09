<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Flight;
use App\Models\User;
use App\Models\UserGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RankingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function flight_ranking_adds_up_the_games_of_each_passenger(): void
    {
        $flight = Flight::factory()->create();
        $arnau = User::factory()->create(['name' => 'Arnau']);
        $marc = User::factory()->create(['name' => 'Marc']);
        UserGame::factory()->for($arnau)->for($flight)->create(['score' => 500, 'multiplier' => 1]);
        UserGame::factory()->for($arnau)->for($flight)->create(['score' => 213, 'multiplier' => 0.5]);
        UserGame::factory()->for($marc)->for($flight)->create(['score' => 244.2, 'multiplier' => 1.1]);
        UserGame::factory()->for($marc)->create(['score' => 5000]);

        $response = $this->getJson("/api/v2/flights/{$flight->id}/ranking");

        $response->assertOk()
            ->assertJsonPath('flight.id', $flight->id)
            ->assertJsonCount(2, 'passengers');
        $this->assertSame(['Arnau', 'Marc'], $response->json('passengers.*.name'));
        $this->assertEquals(
            ['user_id' => $arnau->id, 'name' => 'Arnau', 'total_score' => 713, 'total_multiplier' => 1.5, 'games' => 2],
            $response->json('passengers.0'),
        );
    }

    #[Test]
    public function flight_ranking_returns_at_most_the_limit(): void
    {
        $flight = Flight::factory()->create();
        UserGame::factory(3)->for($flight)->create();

        $this->getJson("/api/v2/flights/{$flight->id}/ranking?limit=2")->assertOk()->assertJsonCount(2, 'passengers');
    }

    #[Test]
    public function airport_ranking_returns_the_flights_of_the_airport_best_first(): void
    {
        $airport = Airport::factory()->create(['name' => 'Valencia Airport']);
        $low = Flight::factory()->for($airport)->create(['score' => 100]);
        $high = Flight::factory()->for($airport)->create(['score' => 900]);
        Flight::factory()->create(['score' => 5000]);

        $response = $this->getJson("/api/v2/airports/{$airport->id}/ranking");

        $response->assertOk()->assertJson(['airport' => ['id' => $airport->id, 'name' => 'Valencia Airport']]);
        $this->assertSame([$high->id, $low->id], $response->json('flights.*.id'));
        $this->assertEquals([900, 100], $response->json('flights.*.score'));
    }

    #[Test]
    public function airport_ranking_returns_at_most_the_limit(): void
    {
        $airport = Airport::factory()->create();
        Flight::factory(3)->for($airport)->create();

        $this->getJson("/api/v2/airports/{$airport->id}/ranking?limit=1")->assertOk()->assertJsonCount(1, 'flights');
    }

    #[Test]
    public function player_games_are_the_best_five_of_the_user_on_the_flight_by_default(): void
    {
        $user = User::factory()->create();
        $flight = Flight::factory()->create();
        foreach ([10, 60, 20, 50, 30, 40] as $score) {
            UserGame::factory()->for($user)->for($flight)->create(['score' => $score]);
        }
        UserGame::factory()->for($flight)->create(['score' => 1000]);
        UserGame::factory()->for($user)->create(['score' => 1000]);

        $response = $this->getJson("/api/v2/flights/{$flight->id}/users/{$user->id}/games");

        $response->assertOk();
        $this->assertEquals([60, 50, 40, 30, 20], $response->json('games.*.score'));
    }

    #[Test]
    public function player_games_return_at_most_the_limit(): void
    {
        $user = User::factory()->create();
        $flight = Flight::factory()->create();
        UserGame::factory(3)->for($user)->for($flight)->create();

        $this->getJson("/api/v2/flights/{$flight->id}/users/{$user->id}/games?limit=2")->assertOk()->assertJsonCount(2, 'games');
    }

    #[Test]
    public function unknown_flights_and_airports_are_not_found(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/v2/flights/999/ranking')->assertNotFound();
        $this->getJson('/api/v2/airports/999/ranking')->assertNotFound();
        $this->getJson("/api/v2/flights/999/users/{$user->id}/games")->assertNotFound();
    }

    #[Test]
    #[DataProvider('invalidLimits')]
    public function it_rejects_an_invalid_limit(string $limit): void
    {
        $flight = Flight::factory()->create();

        $this->getJson("/api/v2/flights/{$flight->id}/ranking?limit={$limit}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidLimits(): iterable
    {
        yield 'zero' => ['0'];
        yield 'over the maximum' => ['101'];
        yield 'text' => ['all'];
    }
}
