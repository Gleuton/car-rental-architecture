<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Models\Client;

class EloquentClientDriverLicenseQuery implements ClientDriverLicenseQueryInterface
{
    public function driverLicenseExpirationOf(string $clientUuid): string
    {
        return Client::query()->whereKey($clientUuid)->firstOrFail()->driver_license_expires_at;
    }
}
