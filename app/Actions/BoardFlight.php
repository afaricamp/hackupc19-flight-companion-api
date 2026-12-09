<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Airport;
use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\User;
use App\Services\FlightDataClient;
use Carbon\CarbonImmutable;

/**
 * Logs a player in: finds or creates the user and the flight, refreshes the
 * flight data when it is old, and gives the player a boarding pass.
 */
final class BoardFlight
{
    public function __construct(
        private readonly FlightDataClient $flightData,
    ) {}

    public function handle(string $userName, string $flightNumber, CarbonImmutable $date): Boarding
    {
        $user = User::firstOrCreate(['name' => $userName]);
        $flight = Flight::firstOrCreate(['number' => $flightNumber, 'date' => $date->toDateString()]);

        if ($flight->needsInfoRefresh(config()->integer('game.flight_info_refresh_minutes'))) {
            $this->refreshInfo($flight, $date);
        }

        $token = bin2hex(random_bytes(32));
        $boardingPass = BoardingPass::create([
            'user_id' => $user->id,
            'flight_id' => $flight->id,
            'token_hash' => BoardingPass::hashToken($token),
            'expires_at' => now()->addHours(config()->integer('game.boarding_pass_hours')),
        ]);

        return new Boarding($user, $flight, $boardingPass, $token);
    }

    /**
     * Without data from the API the flight keeps what it had, if anything.
     */
    private function refreshInfo(Flight $flight, CarbonImmutable $date): void
    {
        $info = $this->flightData->find($flight->number, $date);
        if ($info !== null) {
            $flight->fill([
                'airport_id' => Airport::firstOrCreate(['name' => $info->departure])->id,
                'departure' => $info->departure,
                'arrival' => $info->arrival,
                'status' => $info->status,
            ]);
        }

        $flight->info_checked_at = now()->toImmutable();
        $flight->save();
    }
}
