<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\DTOs;

readonly class CreateRentalDTO
{
    public function __construct(
        public string $carUuid,
        public string $clientUuid,
        public int $dayPriceCents,
        public string $startDate,
        public string $endDate,
    ) {}
}
