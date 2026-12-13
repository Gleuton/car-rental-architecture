<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Models\Car;

class EloquentCarAvailabilityQuery implements CarAvailabilityQueryInterface
{
    public function exists(string $carUuid): bool
    {
        return Car::query()->whereKey($carUuid)->exists();
    }

    public function isAvailable(string $carUuid): bool
    {
        return Car::query()->whereKey($carUuid)->where('is_available', true)->exists();
    }
}
