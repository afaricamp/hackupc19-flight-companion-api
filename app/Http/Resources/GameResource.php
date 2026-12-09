<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\UserGame;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserGame
 */
final class GameResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'flight_id' => $this->flight_id,
            'score' => $this->score,
            'multiplier' => $this->multiplier,
            'played_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
