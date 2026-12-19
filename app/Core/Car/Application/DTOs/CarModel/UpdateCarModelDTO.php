<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\CarModel;

use App\Core\Shared\Domain\Storage\DomainFile;

readonly class UpdateCarModelDTO
{
    public function __construct(
        public string $uuid,
        public ?string $brandUuid,
        public ?string $name,
        public ?DomainFile $image,
        public ?int $doorsNumber,
        public ?int $seatsNumber,
        public ?bool $airbags,
        public ?bool $abs,
    ) {}
}
