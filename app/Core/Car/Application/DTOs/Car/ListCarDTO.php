<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\Car;

class ListCarDTO
{
    public function __construct(
        public ?string $licensePlate,
        public string $orderBy,
        public string $direction,
        public int $perPage,
        public int $page,
    ) {}
}
