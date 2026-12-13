<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Models\Car;

class EloquentCarMileageQuery implements CarMileageQueryInterface
{
    public function currentKm(string $carUuid): int
    {
        return Car::query()->whereKey($carUuid)->firstOrFail()->km;
    }
}
