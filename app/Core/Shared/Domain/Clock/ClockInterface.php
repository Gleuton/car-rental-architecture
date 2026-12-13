<?php

declare(strict_types=1);

namespace App\Core\Shared\Domain\Clock;

use DateTimeImmutable;

interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
