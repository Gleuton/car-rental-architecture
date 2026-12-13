<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Repositories;

use App\Core\Rental\Domain\Collection\RentalCollection;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Filters\RentalFilter;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Application\Pagination\PaginatedResult;
use App\Core\Shared\Domain\ValueObjects\Uuid;

interface RentalRepositoryInterface
{
    public function save(Rental $rental): Rental;

    /**
     * @throws RentalNotFoundException
     */
    public function findByUuid(string $uuid): Rental;

    /**
     * @throws RentalNotFoundException
     */
    public function deleteByUuid(string $uuid): void;

    /**
     * @throws RentalNotFoundException
     */
    public function update(Rental $rental): Rental;

    /**
     * @return PaginatedResult<RentalCollection>
     */
    public function findByFilters(RentalFilter $filters): PaginatedResult;

    public function existsOverlapping(Uuid $carUuid, RentalPeriod $window, ?Uuid $ignoredRentalUuid = null): bool;
}
