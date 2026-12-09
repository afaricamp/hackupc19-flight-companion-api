<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\UserGame;
use Illuminate\Support\Facades\DB;

/**
 * Saves a finished game and adds it to the flight.
 *
 * The game multiplier is added to the flight multiplier, and the game score
 * is multiplied by the flight multiplier: the more people play on a flight,
 * the more each game is worth.
 */
final class RecordGame
{
    public function handle(BoardingPass $boardingPass, float $score, float $multiplier): UserGame
    {
        // Lock the flight so that games ending at the same time do not overwrite each other's totals.
        /** @var UserGame $game */
        $game = DB::transaction(function () use ($boardingPass, $score, $multiplier): UserGame {
            $flight = Flight::query()->lockForUpdate()->findOrFail($boardingPass->flight_id);
            $flight->multiplier += $multiplier;
            $totalScore = $score * $flight->multiplier;
            $flight->score += $totalScore;
            $flight->save();

            $game = UserGame::create([
                'user_id' => $boardingPass->user_id,
                'flight_id' => $flight->id,
                'score' => $totalScore,
                'multiplier' => $multiplier,
            ]);

            return $game->setRelation('flight', $flight);
        });

        return $game;
    }
}
