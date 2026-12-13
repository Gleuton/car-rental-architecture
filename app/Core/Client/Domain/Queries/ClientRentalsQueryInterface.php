<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Queries;

interface ClientRentalsQueryInterface
{
    public function hasRentals(string $clientUuid): bool;
}
