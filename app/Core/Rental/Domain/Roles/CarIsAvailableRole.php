<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Roles;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class CarIsAvailableRole
{
    public function __construct(
        private CarAvailabilityQueryInterface $carQuery,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function validate(Uuid $carUuid): void
    {
        if (! $this->carQuery->isAvailable($carUuid)) {
            throw new RentalDomainException(RentalError::CAR_UNAVAILABLE);
        }
    }
}
