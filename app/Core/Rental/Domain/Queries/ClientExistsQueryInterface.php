<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Queries;

interface ClientExistsQueryInterface
{
    public function exists(string $clientUuid): bool;
}
