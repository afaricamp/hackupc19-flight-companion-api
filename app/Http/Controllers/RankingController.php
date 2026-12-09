<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RankingRequest;
use App\Http\Resources\AirportResource;
use App\Http\Resources\FlightResource;
use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Http\JsonResponse;

final class RankingController
{
    private const DEFAULT_LIMIT = 50;

    /**
     * The passengers of a flight with their total score, best first.
     */
    public function flight(RankingRequest $request, Flight $flight): JsonResponse
    {
        return response()->json([
            'flight' => new FlightResource($flight),
            'passengers' => $flight->passengerRanking($request->limit(self::DEFAULT_LIMIT)),
        ]);
    }

    /**
     * The flights that departed from an airport, best score first.
     */
    public function airport(RankingRequest $request, Airport $airport): JsonResponse
    {
        return response()->json([
            'airport' => new AirportResource($airport),
            'flights' => FlightResource::collection($airport->flightRanking($request->limit(self::DEFAULT_LIMIT))),
        ]);
    }
}
