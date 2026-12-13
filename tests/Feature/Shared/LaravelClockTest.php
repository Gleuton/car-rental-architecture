<?php

declare(strict_types=1);

use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Infra\Clock\LaravelClock;

it('resolves the clock port to the Laravel implementation', function () {
    expect(app(ClockInterface::class))->toBeInstanceOf(LaravelClock::class);
});

it('returns the current moment of the application in UTC', function () {
    $this->travelTo(new DateTimeImmutable('2030-05-20 07:30:15', new DateTimeZone('America/Sao_Paulo')));

    $now = app(ClockInterface::class)->now();

    expect($now->format('Y-m-d H:i:s'))->toBe('2030-05-20 10:30:15')
        ->and($now->getTimezone()->getName())->toBe('UTC');
});
