<?php

declare(strict_types=1);

namespace App\Core\Car\Infra\Queries;

use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;
use App\Models\Rental;

class EloquentCarRentalsQuery implements CarRentalsQueryInterface
{
    public function hasRentals(string $carUuid): bool
    {
        return Rental::query()->where('car_uuid', $carUuid)->exists();
    }
}
