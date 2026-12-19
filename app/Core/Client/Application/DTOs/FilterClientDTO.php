<?php

declare(strict_types=1);

namespace App\Core\Client\Application\DTOs;

readonly class FilterClientDTO
{
    public function __construct(
        public ?string $search,
        public string $orderBy,
        public string $direction,
        public int $perPage,
        public int $page,
    ) {}
}
