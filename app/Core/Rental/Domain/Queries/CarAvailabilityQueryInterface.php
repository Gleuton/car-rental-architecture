<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

interface CarAvailabilityQueryInterface
{
    public function exists(string $carUuid): bool;

    public function isAvailable(string $carUuid): bool;
}
