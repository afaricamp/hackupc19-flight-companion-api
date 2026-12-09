<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BoardingPass;
use App\Models\Flight;
use App\Models\User;

final readonly class Boarding
{
    /**
     * @param  string  $token  Plain bearer token. Only its hash is stored, so this is the only time it is known.
     */
    public function __construct(
        public User $user,
        public Flight $flight,
        public BoardingPass $boardingPass,
        public string $token,
    ) {}
}
