<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BoardingPassFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bearer token that lets a user record games on one flight.
 *
 * @property int $id
 * @property int $user_id
 * @property int $flight_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property-read User $user
 * @property-read Flight $flight
 */
class BoardingPass extends Model
{
    /** @use HasFactory<BoardingPassFactory> */
    use HasFactory, Prunable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'flight_id',
        'token_hash',
        'expires_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Returns the valid boarding pass for a plain token, or null.
     */
    public static function findValid(string $token): ?self
    {
        return self::query()
            ->where('token_hash', self::hashToken($token))
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Expired boarding passes, deleted by the scheduled model:prune command.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<=', now());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Flight, $this>
     */
    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }
}
