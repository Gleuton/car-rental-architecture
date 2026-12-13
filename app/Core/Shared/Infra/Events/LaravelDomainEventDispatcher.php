<?php

declare(strict_types=1);

namespace App\Core\Shared\Infra\Events;

use App\Core\Shared\Domain\Events\DomainEvent;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class LaravelDomainEventDispatcher implements DomainEventDispatcherInterface
{
    public function __construct(private Dispatcher $events) {}

    public function dispatch(DomainEvent $event): void
    {
        $this->events->dispatch($event);
    }
}
