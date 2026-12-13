<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

interface ClientDriverLicenseQueryInterface
{
    public function driverLicenseExpirationOf(string $clientUuid): string;
}
