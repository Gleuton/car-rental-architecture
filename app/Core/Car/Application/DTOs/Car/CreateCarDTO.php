<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\Car;

readonly class CreateCarDTO
{
    public function __construct(
        public string $carModelUuid,
        public string $licensePlate,
        public string $color,
        public bool $isAvailable,
        public int $km,
    ) {}
}
