<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Roles;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use DateTimeImmutable;
use DateTimeZone;

readonly class ClientHasValidDriverLicenseRole
{
    private const string DATE_FORMAT = 'Y-m-d';

    public function __construct(
        private ClientDriverLicenseQueryInterface $clientQuery,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function validate(Uuid $clientUuid, DateTimeImmutable $moment): void
    {
        $momentDate = $moment->setTimezone(new DateTimeZone('UTC'))->format(self::DATE_FORMAT);

        if ($momentDate > $this->clientQuery->driverLicenseExpirationOf($clientUuid)) {
            throw new RentalDomainException(RentalError::DRIVER_LICENSE_EXPIRED);
        }
    }
}
