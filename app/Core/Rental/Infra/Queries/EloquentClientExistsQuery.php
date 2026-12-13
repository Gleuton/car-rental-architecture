<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Models\Client;

class EloquentClientExistsQuery implements ClientExistsQueryInterface
{
    public function exists(string $clientUuid): bool
    {
        return Client::query()->whereKey($clientUuid)->exists();
    }
}
