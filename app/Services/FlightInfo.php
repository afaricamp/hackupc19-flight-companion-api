<?php

declare(strict_types=1);

namespace App\Services;

final readonly class FlightInfo
{
    public function __construct(
        public string $departure,
        public string $arrival,
        public string $status,
    ) {}
}
