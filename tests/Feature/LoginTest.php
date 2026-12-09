<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00:00'));
    }

    #[Test]
    public function it_creates_the_user_the_flight_the_airport_and_a_boarding_pass(): void
    {
        $this->fakeFlightApi();

        $response = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'vy-3306']);

        $flight = Flight::sole();
        $response->assertCreated()->assertJson([
            'expires_at' => '2026-12-10T10:00:00+00:00',
            'user' => ['id' => User::sole()->id, 'name' => 'Arnau'],
            'flight' => [
                'id' => $flight->id,
                'number' => 'VY3306',
                'date' => '2026-12-09',
                'departure' => 'Barcelona',
                'arrival' => 'Moscow, Sheremetyevo',
                'status' => 'Arrived',
                'airport_id' => Airport::sole()->id,
            ],
        ]);
        $token = $response->json('token');
        if (! is_string($token)) {
            self::fail('The response has no token.');
        }
        $this->assertSame(BoardingPass::hashToken($token), BoardingPass::sole()->token_hash);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://aerodatabox.test/flights/number/VY3306/2026-12-09'
            && $request->hasHeader('x-rapidapi-key', 'test-key'));
    }

    #[Test]
    public function it_reuses_the_user_and_the_flight_and_gives_a_new_boarding_pass(): void
    {
        $this->fakeFlightApi();

        $first = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306']);
        $second = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY 3306']);

        $this->assertSame($first->json('user'), $second->json('user'));
        $this->assertSame($first->json('flight'), $second->json('flight'));
        $this->assertNotSame($first->json('token'), $second->json('token'));
        $this->assertSame(1, User::count());
        $this->assertSame(1, Flight::count());
        $this->assertSame(2, BoardingPass::count());
    }

    #[Test]
    public function it_asks_the_flight_api_again_only_after_the_refresh_time(): void
    {
        $this->fakeFlightApi();

        $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306']);
        $this->travel(15)->minutes();
        $this->postJson('/api/v2/login', ['user_name' => 'Marc', 'flight_number' => 'VY3306']);
        Http::assertSentCount(1);

        $this->travel(1)->minutes();
        $this->postJson('/api/v2/login', ['user_name' => 'Marc', 'flight_number' => 'VY3306']);
        Http::assertSentCount(2);
    }

    #[Test]
    public function the_same_number_on_another_date_is_another_flight(): void
    {
        $this->fakeFlightApi();

        $today = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306']);
        $tomorrow = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306', 'date' => '2026-12-10']);

        $tomorrow->assertCreated()->assertJsonPath('flight.date', '2026-12-10');
        $this->assertNotSame($today->json('flight.id'), $tomorrow->json('flight.id'));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/flights/number/VY3306/2026-12-10'));
    }

    #[Test]
    public function it_works_when_the_flight_api_does_not_know_the_flight(): void
    {
        Http::fake(['*' => Http::response(null, 204)]);

        $response = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306']);

        $response->assertCreated()->assertJson([
            'flight' => ['number' => 'VY3306', 'departure' => null, 'arrival' => null, 'status' => null, 'airport_id' => null],
        ]);
        $this->assertSame(0, Airport::count());
    }

    #[Test]
    public function it_keeps_the_known_flight_data_when_the_flight_api_fails(): void
    {
        $flight = Flight::factory()->create([
            'number' => 'VY3306',
            'departure' => 'Valencia',
            'info_checked_at' => now()->subHour(),
        ]);
        Http::fake(['*' => Http::response('Too many requests', 429)]);

        $response = $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306']);

        $response->assertCreated()->assertJson([
            'flight' => ['id' => $flight->id, 'departure' => 'Valencia', 'airport_id' => $flight->airport_id],
        ]);
    }

    #[Test]
    public function it_does_not_call_the_flight_api_without_a_key(): void
    {
        config(['services.aerodatabox.key' => null]);
        Http::fake();

        $this->postJson('/api/v2/login', ['user_name' => 'Arnau', 'flight_number' => 'VY3306'])->assertCreated();

        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[Test]
    #[DataProvider('invalidLogins')]
    public function it_rejects_invalid_input(array $payload, string $field): void
    {
        Http::fake();

        $this->post('/api/v2/login', $payload)->assertUnprocessable()->assertJsonValidationErrors($field);

        Http::assertNothingSent();
        $this->assertSame(0, BoardingPass::count());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidLogins(): iterable
    {
        yield 'no user name' => [['flight_number' => 'VY3306'], 'user_name'];
        yield 'user name too long' => [['user_name' => str_repeat('a', 51), 'flight_number' => 'VY3306'], 'user_name'];
        yield 'no flight' => [['user_name' => 'Arnau'], 'flight_number'];
        yield 'path in flight' => [['user_name' => 'Arnau', 'flight_number' => '../admin'], 'flight_number'];
        yield 'flight as array' => [['user_name' => 'Arnau', 'flight_number' => ['VY3306']], 'flight_number'];
        yield 'date in two days' => [['user_name' => 'Arnau', 'flight_number' => 'VY3306', 'date' => '2026-12-11'], 'date'];
        yield 'date two days ago' => [['user_name' => 'Arnau', 'flight_number' => 'VY3306', 'date' => '2026-12-07'], 'date'];
        yield 'date in another format' => [['user_name' => 'Arnau', 'flight_number' => 'VY3306', 'date' => '09/12/2026'], 'date'];
    }

    #[Test]
    public function it_limits_logins_per_minute(): void
    {
        Http::fake();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v2/login', ['user_name' => "Player {$i}", 'flight_number' => 'VY3306'])->assertCreated();
        }

        $this->postJson('/api/v2/login', ['user_name' => 'Player 10', 'flight_number' => 'VY3306'])->assertTooManyRequests();
    }

    private function fakeFlightApi(): void
    {
        Http::fake([
            'aerodatabox.test/*' => Http::response([
                [
                    'number' => 'VY 3306',
                    'status' => 'Arrived',
                    'departure' => ['airport' => ['name' => 'Barcelona']],
                    'arrival' => ['airport' => ['name' => 'Moscow, Sheremetyevo']],
                ],
            ]),
        ]);
    }
}
