<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordGame;
use App\Http\Requests\RankingRequest;
use App\Http\Requests\RecordGameRequest;
use App\Http\Resources\FlightResource;
use App\Http\Resources\GameResource;
use App\Models\Flight;
use App\Models\User;
use App\Models\UserGame;
use Illuminate\Http\JsonResponse;

final class GameController
{
    private const TOP_GAMES = 5;

    /**
     * Records a finished game of the boarding pass holder, on the boarding pass flight.
     */
    public function store(RecordGameRequest $request, RecordGame $recordGame): JsonResponse
    {
        $boardingPass = $request->boardingPass();
        $game = $recordGame->handle($boardingPass, $request->score(), $request->multiplier());

        return response()->json([
            'game' => new GameResource($game),
            'flight' => new FlightResource($game->flight),
            'top_games' => GameResource::collection(
                UserGame::bestOf($boardingPass->user_id, $boardingPass->flight_id, self::TOP_GAMES),
            ),
        ], JsonResponse::HTTP_CREATED);
    }

    /**
     * The best games of a user on a flight.
     */
    public function index(RankingRequest $request, Flight $flight, User $user): JsonResponse
    {
        return response()->json([
            'games' => GameResource::collection(
                UserGame::bestOf($user->id, $flight->id, $request->limit(self::TOP_GAMES)),
            ),
        ]);
    }
}
