<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\Car;

readonly class UpdateCarDTO
{
    public function __construct(
        public string $uuid,
        public ?string $licensePlate,
        public ?string $color,
        public ?bool $isAvailable,
    ) {}
}
