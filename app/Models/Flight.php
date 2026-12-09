<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\FlightFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A flight number on a date. Its score and multiplier add up every game played on it.
 *
 * @property int $id
 * @property string $number
 * @property string $date Local date of the flight, Y-m-d.
 * @property ?string $departure
 * @property ?string $arrival
 * @property ?string $status
 * @property float $score
 * @property float $multiplier
 * @property ?int $airport_id
 * @property ?CarbonImmutable $info_checked_at
 */
class Flight extends Model
{
    /** @use HasFactory<FlightFactory> */
    use HasFactory;

    /**
     * Same defaults as the columns, so a new flight has them before it is read back.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'score' => 0,
        'multiplier' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'date',
        'departure',
        'arrival',
        'status',
        'score',
        'multiplier',
        'airport_id',
        'info_checked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'multiplier' => 'float',
            'info_checked_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    /**
     * @return HasMany<UserGame, $this>
     */
    public function userGames(): HasMany
    {
        return $this->hasMany(UserGame::class);
    }

    /**
     * The passengers of this flight with the sum of their games, best first.
     *
     * @return Collection<int, array{user_id: int, name: string, total_score: float, total_multiplier: float, games: int}>
     */
    public function passengerRanking(int $limit): Collection
    {
        // Drivers return the aggregates as numbers or numeric strings.
        /** @var Collection<int, object{user_id: int|string, name: string, total_score: float|string, total_multiplier: float|string, games: int|string}> $rows */
        $rows = DB::table('user_games')
            ->join('users', 'users.id', '=', 'user_games.user_id')
            ->where('user_games.flight_id', $this->id)
            ->groupBy('user_games.user_id', 'users.name')
            ->select('user_games.user_id', 'users.name')
            ->selectRaw('sum(user_games.score) as total_score, sum(user_games.multiplier) as total_multiplier, count(*) as games')
            ->orderByDesc('total_score')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row): array => [
            'user_id' => (int) $row->user_id,
            'name' => $row->name,
            'total_score' => (float) $row->total_score,
            'total_multiplier' => (float) $row->total_multiplier,
            'games' => (int) $row->games,
        ]);
    }

    public function needsInfoRefresh(int $minutes): bool
    {
        return $this->info_checked_at === null
            || $this->info_checked_at->addMinutes($minutes)->isPast();
    }
}
