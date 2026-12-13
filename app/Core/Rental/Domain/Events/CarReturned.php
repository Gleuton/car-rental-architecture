<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Events;

use App\Core\Shared\Domain\Events\DomainEvent;

final readonly class CarReturned implements DomainEvent
{
    public function __construct(
        public string $carUuid,
        public int $finalKm,
    ) {}
}
