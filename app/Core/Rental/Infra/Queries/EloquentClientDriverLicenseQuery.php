<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Models\Client;

class EloquentClientDriverLicenseQuery implements ClientDriverLicenseQueryInterface
{
    public function driverLicenseExpirationOf(string $clientUuid): string
    {
        $client = Client::query()->whereKey($clientUuid)->first() ?? throw new RentalDomainException(RentalError::CLIENT_NOT_FOUND);

        return $client->driver_license_expires_at;
    }
}
