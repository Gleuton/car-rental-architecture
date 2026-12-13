<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Roles;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Queries\ClientRentalsQueryInterface;

readonly class ClientWithoutRentalsRole
{
    public function __construct(
        private ClientRentalsQueryInterface $rentalsQuery,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function validate(string $clientUuid): void
    {
        if ($this->rentalsQuery->hasRentals($clientUuid)) {
            throw new ClientDomainException(ClientError::HAS_RENTALS);
        }
    }
}
