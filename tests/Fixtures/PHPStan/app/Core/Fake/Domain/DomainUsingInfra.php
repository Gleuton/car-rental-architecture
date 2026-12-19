<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

use App\Core\Shared\Infra\Clock\LaravelClock;

final class DomainUsingInfra
{
    public function clock(): ?LaravelClock
    {
        return null;
    }
}
