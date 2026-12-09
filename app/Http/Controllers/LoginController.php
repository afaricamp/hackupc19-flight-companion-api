<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\BoardFlight;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\FlightResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

final class LoginController
{
    public function __invoke(LoginRequest $request, BoardFlight $boardFlight): JsonResponse
    {
        $boarding = $boardFlight->handle($request->userName(), $request->flightNumber(), $request->flightDate());

        return response()->json([
            'token' => $boarding->token,
            'expires_at' => $boarding->boardingPass->expires_at->toIso8601String(),
            'user' => new UserResource($boarding->user),
            'flight' => new FlightResource($boarding->flight),
        ], JsonResponse::HTTP_CREATED);
    }
}
