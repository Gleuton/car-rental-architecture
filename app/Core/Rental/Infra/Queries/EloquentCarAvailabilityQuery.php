<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;

class EloquentCarAvailabilityQuery implements CarAvailabilityQueryInterface
{
    public function exists(Uuid $carUuid): bool
    {
        return Car::query()->whereKey($carUuid->value)->exists();
    }

    public function isAvailable(Uuid $carUuid): bool
    {
        return Car::query()->whereKey($carUuid->value)->where('is_available', true)->exists();
    }
}
