<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Client;

class EloquentClientDriverLicenseQuery implements ClientDriverLicenseQueryInterface
{
    public function driverLicenseExpirationOf(Uuid $clientUuid): string
    {
        $client = Client::query()->whereKey($clientUuid->value)->first() ?? throw new RentalDomainException(RentalError::CLIENT_NOT_FOUND);

        return $client->driver_license_expires_at;
    }
}
