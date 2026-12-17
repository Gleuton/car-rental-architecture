<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\Identity;

use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Uuid;

final class ExistingRentalUuid
{
    /**
     * @throws RentalNotFoundException
     */
    public static function fromString(string $rentalUuid): Uuid
    {
        try {
            return Uuid::fromString($rentalUuid);
        } catch (SharedDomainException) {
            throw new RentalNotFoundException();
        }
    }
}
