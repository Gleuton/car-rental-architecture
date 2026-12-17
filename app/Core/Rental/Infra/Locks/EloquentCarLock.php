<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Locks;

use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;
use App\Models\Rental;

final readonly class EloquentCarLock implements CarLockInterface
{
    public function lock(Uuid $carUuid): void
    {
        Car::query()->whereKey($carUuid->value)->lockForUpdate()->first();
    }

    public function lockCarOfRental(Uuid $rentalUuid, Uuid ...$otherCarUuids): void
    {
        $carOfRental = Rental::query()->select('car_uuid')->whereKey($rentalUuid->value);
        $otherCarKeys = array_map(static fn (Uuid $carUuid): string => $carUuid->value, $otherCarUuids);

        Car::query()
            ->whereIn('cars.uuid', $carOfRental)
            ->orWhereIn('cars.uuid', $otherCarKeys)
            ->orderBy('uuid')
            ->lockForUpdate()
            ->get(['uuid']);
    }
}
