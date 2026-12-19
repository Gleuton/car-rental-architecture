<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\Brand;

readonly class FilterBrandDTO
{
    public function __construct(
        public ?string $search,
        public string $orderBy,
        public string $direction,
        public int $perPage,
        public int $page,
    ) {}
}
