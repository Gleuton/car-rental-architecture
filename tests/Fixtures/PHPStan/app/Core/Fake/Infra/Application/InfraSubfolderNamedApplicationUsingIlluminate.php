<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Infra\Application;

use Illuminate\Support\Str;

final class InfraSubfolderNamedApplicationUsingIlluminate
{
    public function identifier(): string
    {
        return (string) Str::uuid();
    }
}
