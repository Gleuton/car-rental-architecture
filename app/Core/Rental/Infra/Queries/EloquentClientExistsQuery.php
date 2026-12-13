<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Queries;

use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Client;

class EloquentClientExistsQuery implements ClientExistsQueryInterface
{
    public function exists(Uuid $clientUuid): bool
    {
        return Client::query()->whereKey($clientUuid->value)->exists();
    }
}
