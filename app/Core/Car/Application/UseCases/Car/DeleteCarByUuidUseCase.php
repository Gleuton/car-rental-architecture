<?php

declare(strict_types=1);

namespace App\Core\Car\Application\UseCases\Car;

use App\Core\Car\Application\DTOs\Car\CarUuidDTO;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Car\Domain\Roles\CarWithoutRentalsRole;

readonly class DeleteCarByUuidUseCase
{
    public function __construct(
        private CarRepositoryInterface $repository,
        private CarWithoutRentalsRole $carWithoutRentalsRole,
    ) {}

    /**
     * @throws CarDomainException
     */
    public function execute(CarUuidDTO $carDto): void
    {
        $this->carWithoutRentalsRole->validate($carDto->uuid);

        $this->repository->deleteByUuid($carDto->uuid);
    }
}
