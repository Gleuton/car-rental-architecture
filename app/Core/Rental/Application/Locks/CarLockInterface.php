<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\Locks;

use App\Core\Shared\Domain\ValueObjects\Uuid;

interface CarLockInterface
{
    public function lock(Uuid $carUuid): void;

    public function lockCarOfRental(Uuid $rentalUuid, Uuid ...$otherCarUuids): void;
}
