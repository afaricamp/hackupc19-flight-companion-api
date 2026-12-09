<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\User;
use App\Models\UserGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class RecordGameTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'a-valid-boarding-pass-token';

    #[Test]
    public function it_multiplies_the_score_by_the_flight_multiplier(): void
    {
        $flight = Flight::factory()->create(['score' => 100, 'multiplier' => 1.5]);
        $boardingPass = BoardingPass::factory()->for($flight)->withToken(self::TOKEN)->create();

        $response = $this->recordGame(['score' => 1000, 'multiplier' => 0.5]);

        $response->assertCreated()->assertJson([
            'game' => ['user_id' => $boardingPass->user_id, 'flight_id' => $flight->id, 'score' => 2000, 'multiplier' => 0.5],
            'flight' => ['id' => $flight->id, 'score' => 2100, 'multiplier' => 2],
            'top_games' => [['score' => 2000]],
        ]);
        $this->assertEquals(2100, $flight->fresh()?->score);
        $this->assertEquals(2, $flight->fresh()?->multiplier);
    }

    #[Test]
    public function it_records_the_game_for_the_boarding_pass_holder_whatever_the_body_says(): void
    {
        $boardingPass = BoardingPass::factory()->withToken(self::TOKEN)->create();
        $otherUser = User::factory()->create();
        $otherFlight = Flight::factory()->create();

        $this->recordGame([
            'score' => 10,
            'multiplier' => 1,
            'user_id' => $otherUser->id,
            'flight_id' => $otherFlight->id,
        ])->assertCreated();

        $game = UserGame::sole();
        $this->assertSame($boardingPass->user_id, $game->user_id);
        $this->assertSame($boardingPass->flight_id, $game->flight_id);
        $this->assertEquals(0, $otherFlight->fresh()?->score);
    }

    #[Test]
    public function it_returns_the_five_best_games_of_the_player_on_the_flight(): void
    {
        $boardingPass = BoardingPass::factory()->withToken(self::TOKEN)->create();
        foreach ([10, 60, 20, 50, 30, 40] as $score) {
            UserGame::factory()->create(['user_id' => $boardingPass->user_id, 'flight_id' => $boardingPass->flight_id, 'score' => $score]);
        }
        UserGame::factory()->create(['flight_id' => $boardingPass->flight_id, 'score' => 1000]);

        $response = $this->recordGame(['score' => 0, 'multiplier' => 0]);

        $this->assertEquals([60, 50, 40, 30, 20], $response->json('top_games.*.score'));
    }

    #[Test]
    public function it_accepts_decimals_with_a_comma(): void
    {
        BoardingPass::factory()->withToken(self::TOKEN)->create();

        $response = $this->withToken(self::TOKEN)->post('/api/v2/games', ['score' => '100,5', 'multiplier' => '1,5']);

        $response->assertCreated();
        $this->assertEquals(1.5, $response->json('flight.multiplier'));
        $this->assertEquals(150.75, $response->json('game.score'));
    }

    #[Test]
    public function it_accepts_the_maximum_score_and_multiplier(): void
    {
        BoardingPass::factory()->withToken(self::TOKEN)->create();

        $this->recordGame(['score' => 1000000, 'multiplier' => 10])->assertCreated();
    }

    #[Test]
    #[DataProvider('invalidTokens')]
    public function it_rejects_requests_without_a_valid_boarding_pass(?string $token, bool $expired): void
    {
        $factory = BoardingPass::factory()->withToken(self::TOKEN);
        ($expired ? $factory->expired() : $factory)->create();

        $request = $token === null ? $this : $this->withToken($token);
        $response = $request->post('/api/v2/games', ['score' => 10, 'multiplier' => 1]);

        $response->assertUnauthorized()->assertJson(['message' => 'Missing, invalid or expired boarding pass.']);
        $this->assertSame(0, UserGame::count());
    }

    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function invalidTokens(): iterable
    {
        yield 'no token' => [null, false];
        yield 'unknown token' => ['another-token', false];
        yield 'expired boarding pass' => [self::TOKEN, true];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[Test]
    #[DataProvider('invalidGames')]
    public function it_rejects_invalid_input(array $payload, string $field): void
    {
        $flight = Flight::factory()->create();
        BoardingPass::factory()->for($flight)->withToken(self::TOKEN)->create();

        $response = $this->withToken(self::TOKEN)->post('/api/v2/games', $payload);

        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, UserGame::count());
        $this->assertEquals(0, $flight->fresh()?->score);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidGames(): iterable
    {
        yield 'no score' => [['multiplier' => 1], 'score'];
        yield 'no multiplier' => [['score' => 10], 'multiplier'];
        yield 'negative score' => [['score' => -5, 'multiplier' => 1], 'score'];
        yield 'text score' => [['score' => 'lots', 'multiplier' => 1], 'score'];
        yield 'score over the maximum' => [['score' => 1000001, 'multiplier' => 1], 'score'];
        yield 'huge score' => [['score' => '1e308', 'multiplier' => 1], 'score'];
        yield 'multiplier over the maximum' => [['score' => 10, 'multiplier' => '10,5'], 'multiplier'];
        yield 'huge multiplier' => [['score' => 10, 'multiplier' => '1e308'], 'multiplier'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    private function recordGame(array $payload): TestResponse
    {
        return $this->withToken(self::TOKEN)->postJson('/api/v2/games', $payload);
    }
}
