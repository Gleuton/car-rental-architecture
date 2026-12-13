<?php

declare(strict_types=1);

use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use App\Core\Shared\Infra\Events\LaravelDomainEventDispatcher;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Events\SomethingHappened;

it('resolves the event dispatcher port to the Laravel implementation', function () {
    expect(app(DomainEventDispatcherInterface::class))->toBeInstanceOf(LaravelDomainEventDispatcher::class);
});

it('delivers the domain event to the registered listeners', function () {
    $receivedEvents = [];
    Event::listen(SomethingHappened::class, static function (SomethingHappened $event) use (&$receivedEvents): void {
        $receivedEvents[] = $event;
    });
    $event = new SomethingHappened('car');

    app(DomainEventDispatcherInterface::class)->dispatch($event);

    expect($receivedEvents)->toBe([$event]);
});
