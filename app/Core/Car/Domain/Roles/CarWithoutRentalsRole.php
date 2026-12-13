<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Roles;

use App\Core\Car\Domain\Errors\CarError;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;

readonly class CarWithoutRentalsRole
{
    public function __construct(
        private CarRentalsQueryInterface $rentalsQuery,
    ) {}

    /**
     * @throws CarDomainException
     */
    public function validate(string $carUuid): void
    {
        if ($this->rentalsQuery->hasRentals($carUuid)) {
            throw new CarDomainException(CarError::HAS_RENTALS);
        }
    }
}
