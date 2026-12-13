<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

use App\Core\Shared\Domain\ValueObjects\Uuid;

interface CarAvailabilityQueryInterface
{
    public function exists(Uuid $carUuid): bool;

    public function isAvailable(Uuid $carUuid): bool;
}
