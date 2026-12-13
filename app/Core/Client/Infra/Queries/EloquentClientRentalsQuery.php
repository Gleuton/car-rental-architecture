<?php

declare(strict_types=1);

namespace App\Core\Client\Infra\Queries;

use App\Core\Client\Domain\Queries\ClientRentalsQueryInterface;
use App\Models\Rental;

class EloquentClientRentalsQuery implements ClientRentalsQueryInterface
{
    public function hasRentals(string $clientUuid): bool
    {
        return Rental::query()->where('client_uuid', $clientUuid)->exists();
    }
}
