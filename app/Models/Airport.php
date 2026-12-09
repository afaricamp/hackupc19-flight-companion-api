<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AirportFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 */
class Airport extends Model
{
    /** @use HasFactory<AirportFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * @return HasMany<Flight, $this>
     */
    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class);
    }

    /**
     * The flights that departed from this airport, best score first.
     *
     * @return Collection<int, Flight>
     */
    public function flightRanking(int $limit): Collection
    {
        return $this->flights()
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }
}
