<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Models\Car;

class EloquentCarMileageQuery implements CarMileageQueryInterface
{
    public function currentKm(string $carUuid): int
    {
        $car = Car::query()->whereKey($carUuid)->first() ?? throw new RentalDomainException(RentalError::CAR_NOT_FOUND);

        return $car->km;
    }
}
