<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Repositories;

use App\Core\Rental\Domain\Collection\RentalCollection;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Filters\RentalFilter;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Application\Pagination\PaginatedResult;

interface RentalRepositoryInterface
{
    public function save(Rental $rental): Rental;

    public function findByUuid(string $uuid): Rental;

    public function deleteByUuid(string $uuid): void;

    public function update(Rental $rental): Rental;

    /**
     * @return PaginatedResult<RentalCollection>
     */
    public function findByFilters(RentalFilter $filters): PaginatedResult;

    public function existsOverlapping(string $carUuid, RentalPeriod $window, ?string $ignoredRentalUuid = null): bool;
}
