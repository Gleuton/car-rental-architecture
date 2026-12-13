<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Repositories;

use App\Core\Car\Domain\Collection\BrandCollection;
use App\Core\Car\Domain\Entity\Brand;
use App\Core\Car\Domain\Exceptions\BrandNotFoundException;
use App\Core\Car\Domain\Filters\BrandFilter;
use App\Core\Shared\Application\Pagination\PaginatedResult;

interface BrandRepositoryInterface
{
    public function existsByName(string $name): bool;

    public function save(Brand $brand): Brand;

    /**
     * @return PaginatedResult<BrandCollection>
     */
    public function findByFilters(BrandFilter $filters): PaginatedResult;

    /**
     * @throws BrandNotFoundException
     */
    public function findByUuid(string $uuid): Brand;

    /**
     * @throws BrandNotFoundException
     */
    public function update(Brand $brand): Brand;

    /**
     * @throws BrandNotFoundException
     */
    public function deleteByUuid(string $uuid): void;

    public function existsByUuid(string $brandUuid): bool;
}
