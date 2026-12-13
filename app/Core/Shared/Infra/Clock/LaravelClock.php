<?php

declare(strict_types=1);

namespace App\Core\Shared\Infra\Clock;

use App\Core\Shared\Domain\Clock\ClockInterface;
use DateTimeImmutable;

final class LaravelClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return now('UTC')->toDateTimeImmutable();
    }
}
