<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Roles;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class ExistsClientRole
{
    public function __construct(
        private ClientExistsQueryInterface $clientQuery,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function validate(Uuid $clientUuid): void
    {
        if (! $this->clientQuery->exists($clientUuid)) {
            throw new RentalDomainException(RentalError::CLIENT_NOT_FOUND);
        }
    }
}
