<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

use App\Core\Shared\Domain\ValueObjects\Uuid;

interface ClientDriverLicenseQueryInterface
{
    public function driverLicenseExpirationOf(Uuid $clientUuid): string;
}
