<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use DateTimeImmutable;

final class CleanApplication
{
    public function __construct(private ClockInterface $clock) {}

    public function moment(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    public function identifier(string $value): Uuid
    {
        return Uuid::fromString($value);
    }
}
