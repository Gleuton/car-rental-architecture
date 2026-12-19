<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

use App\Core\Shared\Domain\Clock\ClockInterface;

final class DomainUsingAnotherContextDomain
{
    public function clock(): ?ClockInterface
    {
        return null;
    }
}
