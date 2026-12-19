<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

final class ApplicationUsingInlineFullyQualifiedInfraName
{
    public function clock(): object
    {
        return new \App\Core\Shared\Infra\Clock\LaravelClock();
    }
}
