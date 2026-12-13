<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Repositories;

use App\Core\Car\Domain\Collection\CarModelCollection;
use App\Core\Car\Domain\Entity\CarModel;
use App\Core\Car\Domain\Exceptions\CarModelNotFoundException;
use App\Core\Car\Domain\Filters\CarModelFilter;
use App\Core\Shared\Application\Pagination\PaginatedResult;

interface CarModelRepositoryInterface
{
    public function save(CarModel $carModel): CarModel;

    /**
     * @throws CarModelNotFoundException
     */
    public function update(CarModel $carModel): CarModel;

    /**
     * @return PaginatedResult<CarModelCollection>
     */
    public function findByFilters(CarModelFilter $filters): PaginatedResult;

    public function findByBrandUuid(string $brandUuid): CarModelCollection;

    public function existsByNameAndBrandUuid(string $name, string $brandUuid): bool;

    public function existsByUuid(string $uuid): bool;

    public function existsByBrandUuid(string $brandUuid): bool;

    /**
     * @throws CarModelNotFoundException
     */
    public function findByUuid(string $uuid): CarModel;

    /**
     * @throws CarModelNotFoundException
     */
    public function deleteByUuid(string $uuid): void;
}
