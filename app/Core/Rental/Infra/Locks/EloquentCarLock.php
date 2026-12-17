<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Locks;

use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;

final readonly class EloquentCarLock implements CarLockInterface
{
    public function lock(Uuid $carUuid): void
    {
        Car::query()->whereKey($carUuid->value)->lockForUpdate()->first();
    }
}
