<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Filters;

use App\Core\Rental\Domain\Enums\RentalStatus;

readonly class RentalFilter
{
    private function __construct(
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

    public static function create(
        ?string $startDateFrom,
        ?string $startDateTo,
        ?string $endDateFrom,
        ?string $endDateTo,
        ?RentalStatus $status,
        ?string $clientUuid,
        ?string $carUuid,
        string $orderBy,
        string $direction,
        int $perPage,
        int $page,
    ): self {
        return new self(
            $startDateFrom,
            $startDateTo,
            $endDateFrom,
            $endDateTo,
            $status,
            $clientUuid,
            $carUuid,
            $orderBy,
            $direction,
            $perPage,
            $page,
        );
    }
}
