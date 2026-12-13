<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Roles;

use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Car\Domain\Exceptions\CarModelDomainException;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;

readonly class CarModelWithoutCarsRole
{
    public function __construct(
        private CarRepositoryInterface $carRepository,
    ) {}

    /**
     * @throws CarModelDomainException
     */
    public function validate(string $carModelUuid): void
    {
        if ($this->carRepository->existsByCarModelUuid($carModelUuid)) {
            throw new CarModelDomainException(CarModelError::HAS_CARS);
        }
    }
}
