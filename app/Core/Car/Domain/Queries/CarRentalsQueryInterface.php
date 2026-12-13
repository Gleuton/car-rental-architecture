<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Queries;

interface CarRentalsQueryInterface
{
    public function hasRentals(string $carUuid): bool;
}
