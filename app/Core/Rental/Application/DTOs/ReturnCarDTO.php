<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\DTOs;

readonly class ReturnCarDTO
{
    public function __construct(
        public string $uuid,
        public int $finalKm,
    ) {}
}
