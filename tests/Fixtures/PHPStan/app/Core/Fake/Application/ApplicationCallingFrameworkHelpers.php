<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

final class ApplicationCallingFrameworkHelpers
{
    public function moment(): string
    {
        return now()->toIso8601String();
    }

    /** @return array<int, int> */
    public function items(): array
    {
        return collect([1, 2])->all();
    }

    public function length(): int
    {
        return strlen('domain');
    }
}
