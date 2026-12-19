<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\DTOs;

use App\Core\Rental\Domain\Enums\RentalStatus;

readonly class FilterRentalDTO
{
    public function __construct(
        public ?string $startDateFrom,
        public ?string $startDateTo,
        public ?string $endDateFrom,
        public ?string $endDateTo,
        public ?RentalStatus $status,
        public ?string $clientUuid,
        public ?string $carUuid,
        public string $orderBy,
        public string $direction,
        public int $perPage,
        public int $page,
    ) {}
}
