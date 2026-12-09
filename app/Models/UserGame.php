<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserGameFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One game played by a user on a flight.
 *
 * @property int $id
 * @property int $user_id
 * @property int $flight_id
 * @property float $score
 * @property float $multiplier
 */
class UserGame extends Model
{
    /** @use HasFactory<UserGameFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'flight_id',
        'score',
        'multiplier',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'multiplier' => 'float',
        ];
    }

    /**
     * The best games of a user on a flight, best first.
     *
     * @return Collection<int, self>
     */
    public static function bestOf(int $userId, int $flightId, int $limit): Collection
    {
        return self::query()
            ->where('flight_id', $flightId)
            ->where('user_id', $userId)
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }

    /**
     * @return BelongsTo<Flight, $this>
     */
    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
