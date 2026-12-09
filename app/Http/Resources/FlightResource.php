<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Flight;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Flight
 */
final class FlightResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'date' => $this->date,
            'departure' => $this->departure,
            'arrival' => $this->arrival,
            'status' => $this->status,
            'airport_id' => $this->airport_id,
            'score' => $this->score,
            'multiplier' => $this->multiplier,
        ];
    }
}
