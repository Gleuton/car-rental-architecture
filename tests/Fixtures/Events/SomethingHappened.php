<?php

declare(strict_types=1);

namespace Tests\Fixtures\Events;

use App\Core\Shared\Domain\Events\DomainEvent;

final readonly class SomethingHappened implements DomainEvent
{
    public function __construct(public string $subject) {}
}
