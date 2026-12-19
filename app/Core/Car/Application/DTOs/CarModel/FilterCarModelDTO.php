<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\CarModel;

readonly class FilterCarModelDTO
{
    public function __construct(
        public ?string $search,
        public ?string $brandUuid,
        public string $orderBy,
        public string $direction,
        public int $perPage,
        public int $page,
    ) {}
}
