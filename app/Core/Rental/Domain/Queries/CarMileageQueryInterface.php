<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

interface CarMileageQueryInterface
{
    public function currentKm(string $carUuid): int;
}
